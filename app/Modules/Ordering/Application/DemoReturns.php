<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application;

use App\Modules\Identity\Contracts\CheckoutAddresses;
use App\Modules\Inventory\Contracts\DemoHolds;
use App\Modules\Ordering\Domain\ReturnState;
use App\Modules\Payments\Contracts\DemoProvider;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorOrderAccess;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final readonly class DemoReturns
{
    public function __construct(private CheckoutAddresses $customers, private VendorOrderAccess $access, private DemoHolds $holds, private DemoProvider $payments) {}

    /** @param iterable<object> $rows */
    private function remaining(int $qty, iterable $rows): int
    {
        foreach ($rows as $row) {
            $qty -= match (ReturnState::from($row->status)) {
                ReturnState::Rejected => 0,
                ReturnState::Closed => $row->received,
                default => $row->qty,
            };
        }

        return $qty;
    }

    /** @param array<string,mixed> $snapshot
     * @param  array<string,mixed>|null  $rights
     * @return array<string,mixed>
     */
    public function present(string $order, int $vendor, string $status, array $snapshot, ?array $rights = null): array
    {
        if ($status !== 'delivered') {
            return [];
        }
        $scope = ['order_id' => $order, 'vendor_id' => $vendor];
        $deadline = Carbon::parse(DB::table('demo_deliveries')->where($scope)->value('confirmed_at'))->addDays(7);
        $all = DB::table('demo_returns')->where($scope)->orderBy('id')->get();
        $lines = [];
        foreach ($snapshot['lines'] as $index => $line) {
            $rows = $all->where('line_no', $index);
            $remaining = $this->remaining($line['qty'], $rows);
            $token = "return|$order|$vendor|$index|";
            $history = [];
            foreach ($rows as $row) {
                $allowed = match (ReturnState::from($row->status)) {
                    ReturnState::Requested => $rights['decide'] ?? false,
                    ReturnState::Approved => $rights['receive'] ?? false,
                    default => false,
                };
                $history[] = ['status' => $row->status, 'qty' => $row->qty, 'reason' => $row->reason, 'rejection' => $row->rejection, 'received' => $row->received, 'resellable' => $row->resellable, 'amount' => $row->amount,
                    'token' => $allowed ? Crypt::encryptString($token.$row->id.'|'.$row->status) : null];
            }
            $lines[] = ['title' => $line['title'], 'sku' => $line['sku'], 'remaining' => $remaining, 'history' => $history,
                'token' => $rights === null && $remaining > 0 && now()->lte($deadline) ? Crypt::encryptString($token.$rows->count().'|buyer') : null];
        }

        return ['returnLines' => $lines, 'returnDeadline' => $deadline->toIso8601String()];
    }

    /** @param array<string,mixed> $data */
    public function apply(int|VendorContext $actor, array $data): void
    {
        abort_unless(DemoCheckout::enabled(), 404);
        try {
            $parts = explode('|', Crypt::decryptString($data['token']));
        } catch (DecryptException) {
            abort(404);
        }
        abort_unless(count($parts) === 6 && $parts[0] === 'return' && ($parts[5] === 'buyer') === is_int($actor), 404);
        [, $order,$vendorId,$position,$revision,$expected] = $parts;
        $vendor = (int) $vendorId;
        $index = (int) $position;
        $scope = ['order_id' => $order, 'vendor_id' => $vendor];
        DB::transaction(function () use ($actor, $scope, $index, $revision, $expected, $data, $order, $vendor): void {
            if (is_int($actor)) {
                $this->customers->lockCustomer($actor);
                abort_unless(DB::table('demo_orders')->where(['id' => $order, 'user_id' => $actor, 'status' => 'paid'])->exists(), 404);
            } else {
                abort_unless($vendor === $actor->vendorId, 404);
                $rights = $this->access->authorize($actor);
                abort_unless($rights[$expected === 'requested' ? 'decide' : 'receive'], 403);
            }
            $store = DB::table('demo_vendor_orders')->where($scope)->lockForUpdate()->first();
            abort_if(! $store || $store->status !== 'delivered', 409);
            $snapshot = json_decode($store->snapshot, true, 512, JSON_THROW_ON_ERROR);
            $line = $snapshot['lines'][$index] ?? abort(404);
            $key = $scope + ['line_no' => $index];
            $query = DB::table('demo_returns')->where($key);
            $rows = (clone $query)->lockForUpdate()->get();
            if (is_int($actor)) {
                $at = DB::table('demo_deliveries')->where($scope)->value('confirmed_at');
                abort_if(! $at || now()->gt(Carbon::parse($at)->addDays(7)) || (int) $revision !== $rows->count(), 409);
                abort_if($data['qty'] > $this->remaining($line['qty'], $rows), 422);
                DB::table('demo_returns')->insert($key + ['qty' => $data['qty'], 'reason' => $data['reason'], 'status' => ReturnState::Requested->value, 'created_at' => now(), 'updated_at' => now()]);

                return;
            }
            $row = $rows->firstWhere('id', (int) $revision);
            $next = ReturnState::from($data['status']);
            abort_if(! $row || $row->status !== $expected || ! ReturnState::from($row->status)->permits($next), 409);
            $fields = ['status' => $next->value, 'updated_at' => now()];
            if ($next === ReturnState::Closed) {
                $received = (int) $data['received'];
                $resellable = (int) $data['resellable'];
                abort_if($received > $row->qty || $resellable > $received, 422);
                if ($resellable > 0) {
                    $this->holds->returnUnits($order, $vendor, $index, $line['qty'], $resellable, $rows->where('resellable', '>', 0)->count() + 1);
                }
                $amount = $received * $line['price'];
                $this->payments->refundGoods($order, $vendor, $amount, $snapshot['goods']);
                $fields += ['received_by' => $actor->userId, 'received' => $received, 'resellable' => $resellable, 'amount' => $amount];
            } else {
                $fields += ['decided_by' => $actor->userId, 'rejection' => $next === ReturnState::Rejected ? $data['reason'] : null];
            }
            $query->where('id', $row->id)->update($fields);
        }, 3);
    }
}
