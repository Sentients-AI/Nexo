<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class StockVariants
{
    public function forVendor(int $vendor): Builder
    {
        return DB::table('variants')->where('vendor_id', $vendor)->select(['id', 'public_id', 'sku']);
    }
}
