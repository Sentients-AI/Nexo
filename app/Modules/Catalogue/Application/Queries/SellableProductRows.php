<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class SellableProductRows
{
    /**
     * The Catalogue-owned conditions. Callers also check vendor approval.
     */
    public static function query(): Builder
    {
        return DB::table('products')
            ->where('products.status', 'active')
            ->whereNull('products.blocked_at')
            ->whereExists(self::activeVariants()->selectRaw('1'));
    }

    public static function activeVariants(): Builder
    {
        return DB::table('variants')
            ->whereColumn('variants.product_id', 'products.id')
            ->where('variants.is_active', true);
    }
}
