<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Application;

use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorOrderAccess;
use App\Shared\Audit\Actor;
use App\Shared\Audit\AuditRecorder;
use App\Shared\DemoSimulator;
use Illuminate\Support\Facades\DB;

final readonly class ShippingSettings
{
    public function __construct(private VendorOrderAccess $access, private AuditRecorder $audit) {}

    public static function seedDefaults(int $vendor): void
    {
        abort_unless(DemoSimulator::enabled(), 404);
        DB::transaction(function () use ($vendor): void {
            DB::table('vendors')->where('id', $vendor)->lockForUpdate()->first();
            if (self::revision($vendor) > 0 || DB::table('demo_rates')->where('vendor_id', $vendor)->exists()) {
                return;
            }
            foreach (['peninsular' => 800, 'east_malaysia' => 1500] as $zone => $fee) {
                DB::table('demo_rates')->insertOrIgnore(['vendor_id' => $vendor, 'zone' => $zone, 'fee' => $fee, 'threshold' => 10000]);
            }
        });
    }

    private static function revision(int $vendor): int
    {
        return (int) DB::table('audit_log')->where('subject_type', 'vendor')->where('subject_id', $vendor)
            ->where('action', 'shipping.updated')->max('id');
    }

    /** @return array<string,mixed> */
    private function snapshot(VendorContext $context): array
    {
        abort_unless(DemoSimulator::enabled(), 404);
        $name = $this->access->authorizeShipping($context);
        $rates = DB::table('demo_rates')->where('vendor_id', $context->vendorId)->orderBy('zone')->lockForUpdate()->get()->keyBy('zone');
        $values = [
            'peninsular' => $rates->get('peninsular')?->fee,
            'east_malaysia' => $rates->get('east_malaysia')?->fee,
            'threshold' => $rates->first()?->threshold,
        ];
        $token = hash('sha256', serialize([$context->vendorId, self::revision($context->vendorId), $values]));

        return compact('name', 'values', 'token');
    }

    /** @return array<string,mixed> */
    public function read(VendorContext $context): array
    {
        return DB::transaction(fn () => $this->snapshot($context));
    }

    /** @return array<string,mixed> */
    public function save(VendorContext $context, string $token, ?int $west, ?int $east, ?int $threshold): array
    {
        return DB::transaction(function () use ($context, $token, $west, $east, $threshold): array {
            $before = $this->snapshot($context);
            abort_unless(hash_equals($before['token'], $token), 409);
            foreach ([$west, $east, $threshold] as $amount) {
                abort_if($amount !== null && ($amount < 0 || $amount > 4294967295), 422);
            }
            abort_if($threshold === 0, 422);
            $vendor = $context->vendorId;
            $fees = ['peninsular' => $west, 'east_malaysia' => $east];
            $after = $fees + ['threshold' => $west === null && $east === null ? null : $threshold];
            if ($before['values'] === $after && self::revision($vendor) > 0) {
                return $before;
            }

            DB::table('demo_rates')->where('vendor_id', $vendor)->delete();
            foreach ($fees as $zone => $fee) {
                if ($fee !== null) {
                    DB::table('demo_rates')->insert(['vendor_id' => $vendor, 'zone' => $zone, 'fee' => $fee, 'threshold' => $threshold]);
                }
            }
            $this->audit->record(Actor::user($context->userId), 'shipping.updated', 'vendor', $vendor, $before['values'], $after);

            return $this->snapshot($context);
        }, 3);
    }
}
