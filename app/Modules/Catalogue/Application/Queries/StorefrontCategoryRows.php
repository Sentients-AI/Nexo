<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class StorefrontCategoryRows
{
    public static function query(): Builder
    {
        // The schema limits category depth to three.
        return DB::table('categories as category')
            ->leftJoin('categories as parent', 'parent.id', '=', 'category.parent_id')
            ->leftJoin('categories as grandparent', 'grandparent.id', '=', 'parent.parent_id')
            ->where('category.is_active', true)
            ->whereRaw('COALESCE(parent.is_active, 1) = 1')
            ->whereRaw('COALESCE(grandparent.is_active, 1) = 1');
    }
}
