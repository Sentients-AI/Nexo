<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts;

use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorOrderAccess;
use App\Shared\DemoSimulator;
use Illuminate\Support\Facades\DB;

final readonly class LowStock
{
    public const string PREDICATE = 's.low_stock_threshold IS NOT NULL AND s.on_hand - s.reserved <= s.low_stock_threshold';

    public function __construct(private VendorOrderAccess $access) {}

    public function count(VendorContext $context): int
    {
        abort_unless(DemoSimulator::enabled(), 404);
        abort_unless($this->access->authorize($context)['stock'], 403);

        return DB::table('stock_levels as s')->where('s.vendor_id', $context->vendorId)->whereRaw(self::PREDICATE)->count();
    }
}
