<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application;

use App\Modules\Identity\Contracts\CheckoutAddresses;
use App\Modules\Ordering\Domain\Fulfilment;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorOrderAccess;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final readonly class DemoDelivery
{
    public const int CONFIRM_AFTER_DAYS = 10;

    public function __construct(private CheckoutAddresses $customers, private VendorOrderAccess $access) {}

    /** @return array<string,mixed> */
    public function presentation(string $id, int $vendor, string $status, string $side, bool $allowed = true): array
    {
        if ($status === 'delivered') {
            $record = DB::table('demo_deliveries')->where('order_id', $id)->where('vendor_id', $vendor)->firstOrFail();

            return ['delivery' => ['actor' => $record->actor, 'time' => Carbon::parse($record->confirmed_at)->toIso8601String()]];
        }
        if ($status !== 'shipped' || ! $allowed) {
            return [];
        }

        return ['deliveryToken' => Crypt::encryptString("delivery|$side|$id|$vendor")];
    }

    public function confirm(string $token, VendorContext|int $actor): void
    {
        abort_unless(DemoCheckout::enabled(), 404);
        $side = is_int($actor) ? 'buyer' : 'vendor';
        try {
            $parts = explode('|', Crypt::decryptString($token));
        } catch (DecryptException) {
            abort(404);
        }
        abort_unless(count($parts) === 4 && $parts[0] === 'delivery' && $parts[1] === $side, 404);
        $id = $parts[2];
        $vendor = (int) $parts[3];
        DB::transaction(function () use ($actor, $id, $vendor, $side): void {
            if (is_int($actor)) {
                $this->customers->lockCustomer($actor);
                abort_unless(DB::table('demo_orders')->where('id', $id)->where('user_id', $actor)->where('status', 'paid')->exists(), 404);
                $user = $actor;
            } else {
                abort_unless($actor->vendorId === $vendor, 404);
                abort_unless($this->access->authorize($actor)['fulfil'], 403);
                $user = $actor->userId;
            }
            $this->record($id, $vendor, $side, $user);
        }, 3);
    }

    private function record(string $id, int $vendor, string $side, ?int $user): void
    {
        $scope = ['order_id' => $id, 'vendor_id' => $vendor];
        $query = DB::table('demo_vendor_orders')->where($scope);
        $row = (clone $query)->lockForUpdate()->first();
        abort_if($row === null, 404);
        if ($row->status === 'delivered') {
            return;
        }
        abort_unless(Fulfilment::tryFrom($row->status)?->permits(Fulfilment::Delivered) === true, 409);
        $shipment = DB::table('demo_fulfilment_events')->where($scope)->where('status', 'shipped')->first();
        abort_if($shipment === null, 409);
        if ($side === 'system' && Carbon::parse($shipment->created_at)->addDays(self::CONFIRM_AFTER_DAYS)->isFuture()) {
            return;
        }
        DB::table('demo_deliveries')->insert($scope + ['actor' => $side, 'user_id' => $user, 'confirmed_at' => now()]);
        $query->update(['status' => Fulfilment::Delivered->value]);
    }

    public function sweep(): void
    {
        abort_unless(DemoCheckout::enabled(), 404);
        $due = DB::table('demo_fulfilment_events as e')->join('demo_vendor_orders as v', function ($join): void {
            $join->on('e.vendor_id', '=', 'v.vendor_id')->on('e.order_id', '=', 'v.order_id');
        })->where('v.status', 'shipped')->where('e.status', 'shipped')->where('e.created_at', '<=', now()->subDays(self::CONFIRM_AFTER_DAYS))
            ->orderBy('e.id')->limit(250)->get(['e.order_id', 'e.vendor_id']);
        foreach ($due as $row) {
            DB::transaction(function () use ($row): void {
                $this->record($row->order_id, $row->vendor_id, 'system', null);
            }, 3);
        }
    }
}
