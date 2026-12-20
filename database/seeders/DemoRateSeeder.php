<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DemoRateSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('demo') && DB::getDefaultConnection() === 'mariadb', 403);
        foreach (DB::table('stock_levels')->distinct()->pluck('vendor_id') as $vendor) {
            foreach (['peninsular' => 800, 'east_malaysia' => 1500] as $zone => $fee) {
                DB::table('demo_rates')->insertOrIgnore(['vendor_id' => $vendor, 'zone' => $zone, 'fee' => $fee, 'threshold' => 10000]);
            }
        }
    }
}
