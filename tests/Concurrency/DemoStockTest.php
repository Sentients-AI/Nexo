<?php

declare(strict_types=1);
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concurrency\Harness\Concurrently;
use Tests\Concurrency\Scenarios\ReserveLastUnit;

require_once __DIR__.'/../Feature/Catalogue/DemoProduct.php';

it('reserves the last unit for exactly one competing order', function (): void {
    storefrontPageProduct();
    $v = DB::table('variants')->where('sku', 'NOTE-0')->first();
    DB::table('stock_levels')->insert(['variant_id' => $v->id, 'vendor_id' => $v->vendor_id, 'on_hand' => 1]);
    $args = ['variant' => $v->id];
    foreach ([0, 1] as $i) {
        $user = DB::table('users')->insertGetId(['name' => 'Demo', 'email' => "buyer$i@example.invalid", 'password' => 'disabled']);
        $args['order'.$i] = (string) Str::uuid();
        DB::table('demo_orders')->insert(['id' => $args['order'.$i], 'user_id' => $user, 'checkout_key' => (string) Str::uuid(), 'total' => 1500, 'status' => 'pending', 'address' => 'Demo', 'expires_at' => now()->addMinutes(15)]);
    }
    [$a,$b] = Concurrently::run(app(), ReserveLastUnit::class, workers: 2, arguments: $args);
    expect([$a->get('status'), $b->get('status')])->toEqualCanonicalizing([200, 409]);
    expect(DB::table('demo_holds')->count())->toBe(1);
});
