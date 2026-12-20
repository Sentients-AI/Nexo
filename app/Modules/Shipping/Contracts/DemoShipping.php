<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Contracts;

use Illuminate\Support\Facades\DB;

final class DemoShipping
{
    public function quote(int $vendor, string $zone, int $goods, bool $lock): ?int
    {
        $query = DB::table('demo_rates')->where('vendor_id', $vendor)->where('zone', $zone);
        $rate = ($lock ? $query->lockForUpdate() : $query)->first();
        if (! $rate) {
            return null;
        }

        return $rate->threshold !== null && $goods >= $rate->threshold ? 0 : $rate->fee;
    }
}
