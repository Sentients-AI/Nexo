<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

final class DemoCartStockSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('demo') || DB::getDefaultConnection() !== 'mariadb') {
            throw new LogicException('Synthetic MariaDB demo only.');
        }

        $variants = DB::table('variants')->join('products', 'products.id', '=', 'variants.product_id')
            ->whereIn('products.public_id', [
                '01MA018ZP9A8H5Y7JC7XQWNE0J', '01MA018ZPB4WCEJYGR8XVA73NS',
                '01MA01909VRWDE2Z3XDBWWSCN1', '01MA01909X2WJ2R6FJSDXAF1RZ',
                '01MA0190YF7A99BRE3VXH6KETA', '01MA0190YGPT8HH3RKNQY6BH6C',
            ])->where('variants.is_active', true)->get(['variants.id', 'variants.vendor_id']);

        DB::transaction(static function () use ($variants): void {
            foreach ($variants as $variant) {
                if (! DB::table('stock_levels')->where('variant_id', $variant->id)->exists()) {
                    DB::table('stock_levels')->insert(['variant_id' => $variant->id, 'vendor_id' => $variant->vendor_id, 'on_hand' => 10]);
                }
            }
        });
    }
}
