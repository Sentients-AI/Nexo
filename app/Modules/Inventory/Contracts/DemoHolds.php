<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts;

use Illuminate\Support\Facades\DB;

final class DemoHolds
{
    public function reserve(string $order, int $variant, int $qty): void
    {
        $stock = DB::table('stock_levels')->where('variant_id', $variant)->lockForUpdate()->first();
        abort_if(! $stock || $stock->on_hand - $stock->reserved < $qty, 409);
        DB::table('demo_holds')->insert(['order_id' => $order, 'variant_id' => $variant, 'qty' => $qty, 'status' => 'active']);
        $this->move($order, $variant, 'reserve', $qty, 0);
    }

    private function move(string $order, int $variant, string $action, int $reserved, int $goods): void
    {
        DB::table('stock_levels')->where('variant_id', $variant)->incrementEach(['reserved' => $reserved, 'on_hand' => $goods, 'version' => 1]);
        DB::table('demo_movements')->insert(['order_id' => $order, 'variant_id' => $variant, 'action' => $action, 'reserved_delta' => $reserved, 'on_hand_delta' => $goods]);
    }

    public function finish(string $order, bool $paid): void
    {
        $holds = DB::table('demo_holds')->where('order_id', $order)->where('status', 'active');
        foreach ((clone $holds)->orderBy('variant_id')->lockForUpdate()->get() as $hold) {
            $this->move($order, $hold->variant_id, $paid ? 'consume' : 'release', -$hold->qty, $paid ? -$hold->qty : 0);
        }
        $holds->update(['status' => $paid ? 'consumed' : 'released']);
    }
}
