<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Shipping\Application\ShippingSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DemoRateSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('demo') && DB::getDefaultConnection() === 'mariadb', 403);
        foreach (DB::table('stock_levels')->distinct()->pluck('vendor_id') as $vendor) {
            ShippingSettings::seedDefaults($vendor);
        }
    }
}
