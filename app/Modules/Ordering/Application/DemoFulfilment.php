<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application;

use App\Modules\Identity\Contracts\CheckoutAddresses;
use App\Modules\Inventory\Contracts\DemoHolds;
use App\Modules\Ordering\Domain\Fulfilment;
use App\Modules\Payments\Contracts\DemoProvider;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorOrderAccess;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final readonly class DemoFulfilment
{
    public function __construct(private CheckoutAddresses $customers, private VendorOrderAccess $access, private DemoHolds $holds, private DemoProvider $payments) {}

    public function token(int $vendor, string $order, string $status): string
    {
        return Crypt::encryptString("fulfil|$vendor|$order|$status");
    }

    public function buyerToken(string $order, int $vendor): string
    {
        return Crypt::encryptString("buyer-cancel|$order|$vendor");
    }

    public function cancelByBuyer(int $buyer, string $token, string $reason): string
    {
        abort_unless(DemoCheckout::enabled(), 404);
        try {
            $parts = explode('|', Crypt::decryptString($token));
        } catch (DecryptException) {
            abort(404);
        }
        abort_unless(count($parts) === 3 && $parts[0] === 'buyer-cancel', 404);
        [, $id, $vendor] = $parts;
        DB::transaction(function () use ($buyer, $id, $vendor, $reason): void {
            $this->customers->lockCustomer($buyer);
            abort_unless(DB::table('demo_orders')->where('id', $id)->where('user_id', $buyer)->exists(), 404);
            $this->transition($id, (int) $vendor, $buyer, Fulfilment::Awaiting->value, Fulfilment::Cancelled, null, null, $reason);
        }, 3);

        return $id;
    }

    public function apply(VendorContext $context, string $token, Fulfilment $next, ?string $carrier, ?string $tracking, ?string $reason): void
    {
        abort_unless(DemoCheckout::enabled(), 404);
        abort_if($next === Fulfilment::Delivered, 409);
        try {
            $parts = explode('|', Crypt::decryptString($token));
        } catch (DecryptException) {
            abort(404);
        }
        abort_unless(count($parts) === 4 && $parts[0] === 'fulfil' && $parts[1] === (string) $context->vendorId, 404);
        [, , $id, $expected] = $parts;
        DB::transaction(function () use ($context, $id, $expected, $next, $carrier, $tracking, $reason): void {
            $rights = $this->access->authorize($context);
            $cancel = $next === Fulfilment::Cancelled;
            abort_unless($rights[$cancel ? 'cancel' : 'fulfil'], 403);
            $this->transition($id, $context->vendorId, $context->userId, $expected, $next, $carrier, $tracking, $reason);
        }, 3);
    }

    private function transition(string $id, int $vendor, int $actor, string $expected, Fulfilment $next, ?string $carrier, ?string $tracking, ?string $reason): void
    {
        $cancel = $next === Fulfilment::Cancelled;
        $query = DB::table('demo_vendor_orders')->where('vendor_id', $vendor)->where('order_id', $id);
        $row = (clone $query)->lockForUpdate()->first();
        abort_if($row === null, 404);
        abort_unless($row->status === $expected && Fulfilment::tryFrom($row->status)?->permits($next) === true, 409);
        abort_unless(DB::table('demo_orders')->where('id', $id)->value('status') === 'paid', 409);
        if ($cancel) {
            abort_if(blank($reason), 422);
            $snapshot = json_decode($row->snapshot, true, 512, JSON_THROW_ON_ERROR);
            $this->holds->restoreStore($id, $vendor);
            $this->payments->refundStore($id, $vendor, $snapshot['goods'] + $snapshot['fee']);
        }
        if ($next === Fulfilment::Shipped) {
            abort_if(blank($carrier) || blank($tracking), 422);
        }
        $query->update(['status' => $next->value]);
        DB::table('demo_fulfilment_events')->insert([
            'order_id' => $id, 'vendor_id' => $vendor, 'user_id' => $actor,
            'previous' => $row->status, 'status' => $next->value,
            'reason' => $cancel ? $reason : null,
            'carrier' => $next === Fulfilment::Shipped ? $carrier : null,
            'tracking' => $next === Fulfilment::Shipped ? $tracking : null,
        ]);
    }

    /** @return array<string,mixed> */
    public function details(string $order, int $vendor, string $status): array
    {
        $scope = ['order_id' => $order, 'vendor_id' => $vendor];

        $events = DB::table('demo_fulfilment_events')->where($scope)->orderBy('id')
            ->get(['status', 'carrier', 'tracking', 'reason', 'created_at']);
        $timeline = [];
        $autoConfirmAt = null;
        foreach ($events as $event) {
            $time = Carbon::parse($event->created_at);
            $timeline[] = [
                'status' => $event->status,
                'carrier' => $event->carrier,
                'tracking' => $event->tracking,
                'reason' => $event->reason,
                'time' => $time->toIso8601String(),
            ];
            if ($event->status === Fulfilment::Shipped->value && $status === Fulfilment::Shipped->value) {
                $autoConfirmAt = $time->addDays(DemoDelivery::CONFIRM_AFTER_DAYS)->toIso8601String();
            }
        }

        return [
            'events' => $timeline,
            'autoConfirmAt' => $autoConfirmAt,
            'refund' => DB::table('demo_refunds')->where($scope)->value('amount'),
        ];
    }
}
