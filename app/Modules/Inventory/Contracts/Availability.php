<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts;

use Illuminate\Support\Facades\DB;

final class Availability
{
    public function remaining(int $variant): int
    {
        $stock = DB::table('stock_levels')->where('variant_id', $variant)->first();

        return $stock === null ? 0 : $stock->on_hand - $stock->reserved;
    }
}
