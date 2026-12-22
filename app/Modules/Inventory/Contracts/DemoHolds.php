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

    public function returnUnits(string $order, int $vendor, int $index, int $purchased, int $units, int $sequence): void
    {
        // DemoCheckout snapshots each store's lines in ascending variant ID order.
        $hold = DB::table('demo_holds as h')->join('stock_levels as s', 's.variant_id', '=', 'h.variant_id')
            ->where('h.order_id', $order)->where('s.vendor_id', $vendor)->where('h.status', 'consumed')
            ->orderBy('h.variant_id')->offset($index)->lockForUpdate()->first(['h.qty', 'h.variant_id']);
        abort_if(! $hold || $hold->qty !== $purchased || $units < 1 || $units > $purchased, 409);
        $this->move($order, $hold->variant_id, 'return-'.$sequence, 0, $units);
    }

    public function restoreStore(string $order, int $vendor): void
    {
        $holds = DB::table('demo_holds as h')->join('stock_levels as s', 's.variant_id', '=', 'h.variant_id')
            ->where('s.vendor_id', $vendor)->where('h.order_id', $order)->where('h.status', 'consumed')
            ->orderBy('h.variant_id')->lockForUpdate()->get(['h.variant_id', 'h.qty']);
        abort_if($holds->isEmpty(), 409);
        foreach ($holds as $hold) {
            $this->move($order, $hold->variant_id, 'restock', 0, $hold->qty);
            DB::table('demo_holds')->where('order_id', $order)->where('variant_id', $hold->variant_id)->update(['status' => 'restocked']);
        }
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
