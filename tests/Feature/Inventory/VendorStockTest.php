<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\User;
use App\Modules\Inventory\Contracts\DemoHolds;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require_once __DIR__.'/../Catalogue/DemoProduct.php';

beforeEach(function (): void {
    config(['cart.simulator' => true]);
    storefrontPageProduct();
    $this->actor = User::factory()->create();
    $this->actingAs($this->actor);
    $v = DB::table('variants')->first();
    $this->v = $v;
    DB::table('vendor_members')->insert(['vendor_id' => $v->vendor_id, 'user_id' => $this->actor->id, 'role' => 'owner']);
    DB::table('stock_levels')->insert(['vendor_id' => $v->vendor_id, 'variant_id' => $v->id, 'on_hand' => 10]);
    $this->payload = ['variant' => $v->public_id, 'kind' => 'receive', 'quantity' => 3, 'reason' => 'Delivery', 'version' => 0, 'requestId' => (string) Str::uuid()];
});

it('replays a receipt once and protects physical counts against checkout', function (string $role): void {
    DB::table('vendor_members')->update(['role' => $role]);
    $url = '/vendor/stock';
    $this->get($url)->assertOk()->assertInertia(fn ($p) => $p->where('items.0.sku', 'NOTE-0'));
    $this->postJson($url, $this->payload)->assertOk()->assertJsonPath('result', 13);
    $holds = app(DemoHolds::class);
    $order = (string) Str::uuid();
    DB::table('demo_orders')->insert(['id' => $order, 'user_id' => $this->actor->id, 'checkout_key' => (string) Str::uuid(), 'status' => 'pending_payment', 'address' => '{}', 'total' => 100, 'expires_at' => now()->addMinutes(15)]);
    $holds->reserve($order, $this->v->id, 4);
    $this->postJson($url, $this->payload)->assertOk()->assertJsonPath('result', 13);
    $this->postJson($url, ['quantity' => 7] + $this->payload)->assertConflict();
    $count = ['kind' => 'count', 'requestId' => (string) Str::uuid()] + $this->payload;
    $this->postJson($url, $count)->assertConflict()->assertJsonPath('reserved', 4)->assertJsonPath('on_hand', 13);
    $this->postJson($url, ['version' => 2] + $count)->assertUnprocessable()->assertJsonPath('error', 'floor');
    $this->postJson($url, ['version' => 2, 'quantity' => 9] + $count)->assertOk();
    $holds->finish($order, true);
    $holds->restoreStore($order, $this->v->vendor_id);
    $this->get('/ms/vendor/stock?variant='.$this->v->public_id)->assertOk()->assertInertia(fn ($p) => $p->where('item.on_hand', 9)->has('history', 5)->where('opening.on_hand', 10)->where('opening.reserved', 0));
    $this->assertDatabaseCount('demo_stock_adjustments', 2);
    $this->assertDatabaseHas('audit_log', ['action' => 'stock.adjusted', 'actor_user_id' => $this->actor->id]);
})->with(['owner', 'manager', 'fulfilment']);

it('rejects a revoked role and another store even with a known variant', function (): void {
    DB::table('vendor_members')->update(['role' => 'finance']);
    $this->get('/vendor/stock')->assertForbidden();
    $this->postJson('/vendor/stock', $this->payload)->assertForbidden();
    $other = DB::table('vendors')->insertGetId(['slug' => 'other', 'name' => 'Other', 'status' => 'approved']);
    DB::table('vendor_members')->update(['role' => 'manager', 'vendor_id' => $other]);
    $this->get('/ar/vendor/stock?variant='.$this->v->public_id)->assertNotFound();
    $this->postJson('/vendor/stock', $this->payload)->assertNotFound();
    $this->assertDatabaseCount('demo_stock_adjustments', 0);
    config(['cart.simulator' => false]);
    $this->get('/vendor/stock')->assertNotFound();
});

it('enforces the store and variant pair in MySQL', function (): void {
    $this->postJson('/vendor/stock', $this->payload)->assertOk();
    $other = DB::table('vendors')->insertGetId(['slug' => 'other', 'name' => 'Other', 'status' => 'approved']);
    expect(fn () => DB::table('demo_stock_adjustments')->update(['vendor_id' => $other]))->toThrow(QueryException::class);
});

it('rolls back a stock change on audit failure', function (): void {
    DB::listen(function ($query): void {
        if (str_starts_with($query->sql, 'insert') && str_contains($query->sql, 'audit_log')) {
            throw new RuntimeException('audit failure');
        }
    });
    $this->withoutExceptionHandling();
    expect(fn () => $this->postJson('/vendor/stock', $this->payload))->toThrow(RuntimeException::class, 'audit failure');
    $this->assertDatabaseCount('demo_stock_adjustments', 0);
    $this->assertDatabaseHas('stock_levels', ['on_hand' => 10, 'version' => 0]);
});

it('applies signed corrections and damage and reconciles a resellable return', function (): void {
    $url = '/vendor/stock';
    foreach ([['damage', 2, 8], ['correction', -3, 5], ['correction', 1, 6]] as [$kind,$quantity,$result]) {
        $this->postJson($url, ['kind' => $kind, 'quantity' => $quantity, 'requestId' => (string) Str::uuid()] + $this->payload)->assertOk()->assertJsonPath('result', $result);
    }
    $order = (string) Str::uuid();
    DB::table('demo_orders')->insert(['id' => $order, 'user_id' => $this->actor->id, 'checkout_key' => (string) Str::uuid(), 'status' => 'pending_payment', 'address' => '{}', 'total' => 100, 'expires_at' => now()->addMinutes(15)]);
    $holds = app(DemoHolds::class);
    $holds->reserve($order, $this->v->id, 2);
    $holds->finish($order, true);
    $holds->returnUnits($order, $this->v->vendor_id, 0, 2, 1, 1);
    $journal = '/vendor/stock?variant='.$this->v->public_id.'&movement=';
    foreach (['damage' => 1, 'correction' => 2, 'returned' => 1, 'reserve' => 1, 'consume' => 1, 'release' => 0] as $kind => $size) {
        $this->get($journal.$kind)->assertInertia(fn ($p) => $p
            ->where('movement', $kind)->has('history', $size)
            ->where('opening.on_hand', 10)->where('opening.reserved', 0)
            ->where('item.on_hand', 5));
    }
    $this->getJson($journal.'unknown')->assertUnprocessable();
    $this->get('/ar/vendor/stock?variant='.$this->v->public_id)->assertInertia(fn ($p) => $p->where('item.on_hand', 5)->where('opening.on_hand', 10)->has('history', 6));
});

it('filters available, fully reserved and sold-out SKUs without treating wildcards as search operators', function (): void {
    $url = '/vendor/stock?sku=OTE-&availability=';
    $this->get($url.'available')->assertInertia(fn ($p) => $p->where('items.0.sku', 'NOTE-0'));
    $this->get('/vendor/stock?sku=%25')->assertInertia(fn ($p) => $p->has('items', 0));
    DB::table('stock_levels')->where('variant_id', $this->v->id)->update(['reserved' => 10]);
    $this->get($url.'available')->assertInertia(fn ($p) => $p->has('items', 0));
    $this->get($url.'reserved')->assertInertia(fn ($p) => $p->has('items', 1));
    DB::table('stock_levels')->where('variant_id', $this->v->id)->update(['reserved' => 0, 'on_hand' => 0]);
    $this->get($url.'reserved')->assertInertia(fn ($p) => $p->has('items', 0));
    $this->get($url.'empty')->assertInertia(fn ($p) => $p->has('items', 1));
    $this->getJson($url.'other')->assertUnprocessable();
});
