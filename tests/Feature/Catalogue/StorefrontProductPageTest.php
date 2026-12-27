<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/DemoProduct.php';

it('renders a public product in the selected storefront locale', function (string $prefix, string $locale, string $direction): void {
    $id = storefrontPageProduct();
    $this->get($prefix.'/products/'.$id)->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Storefront/Product')
            ->where('locale', $locale)
            ->where('direction', $direction)
            ->where('publicId', $id)
            ->where('product', [
                'title' => 'Notebook',
                'description' => 'Lined pages',
                'brand' => 'Example Stationery',
                'price' => ['amount' => 1500, 'currency' => 'MYR'],
                'compareAt' => ['amount' => 2500, 'currency' => 'MYR'],
                'hasPriceRange' => false,
            ])
            ->where('alternates.ar', url('/ar/products/'.$id))
            ->where('alternates.x-default', url('/products/'.$id)));
})->with([['', 'en', 'ltr'], ['/ar', 'ar', 'rtl'], ['/ms', 'ms', 'ltr']]);

it('displays the lowest active price without an ambiguous comparison across variants', function (): void {
    $id = storefrontPageProduct(multiplePrices: true);
    $this->get('/products/'.$id)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('product.price.amount', 1500)
            ->where('product.hasPriceRange', true)->where('product.compareAt', null));
});

it('renders a localized 404 for products that cannot be displayed', function (string $visibility): void {
    $id = $visibility === 'missing' ? (string) Str::ulid() : storefrontPageProduct($visibility);
    $this->get('/ar/products/'.$id)->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Errors/ErrorPage')->where('locale', 'ar')->missing('product'));
})->with(['missing', 'draft', 'blocked', 'suspended', 'inactive']);

it('checks variant availability, owner, and price again at checkout', function (): void {
    $product = storefrontPageProduct('visible', true);
    $v = DB::table('variants')->where('sku', 'NOTE-1')->first();
    $stock = ['variant_id' => $v->id, 'vendor_id' => $v->vendor_id, 'on_hand' => 5, 'reserved' => 2];
    DB::table('stock_levels')->insert($stock);
    $this->get('/products/'.$product)->assertInertia(fn (Assert $p) => $p->where('choices.0.max', 3)->has('choices', 2));
    $data = ['variant' => $v->public_id, 'qty' => 2, 'price' => 1500];
    $this->post('/cart', $data)->assertRedirect('/cart');
    $this->post('/cart', $data)->assertSessionHasErrors('cart');
    $id = DB::table('cart_lines')->value('id');
    $this->get('/checkout')->assertInertia(fn (Assert $p) => $p->where('subtotal', 3000)->where('cart.count', 2));
    DB::table('variants')->where('id', $v->id)->update(['price_minor' => 1600]);
    $this->get('/checkout')->assertRedirect('/cart');
    $this->patch('/cart/'.$id, ['qty' => 2, 'price' => 1600])->assertRedirect('/cart');
    $this->get('/checkout')->assertInertia(fn (Assert $p) => $p->where('subtotal', 3200));
    DB::table('stock_levels')->update(['reserved' => 4]);
    $this->get('/checkout')->assertRedirect('/cart');
    $this->flushSession();
    $this->delete('/cart/'.$id)->assertNotFound();
    expect(DB::table('cart_lines')->count())->toBe(1);
    expect(fn () => DB::table('cart_lines')->update(['qty' => 21]))->toThrow(QueryException::class);
    expect(fn () => DB::table('stock_levels')->update(['reserved' => 6]))->toThrow(QueryException::class);
});

it('merges a session cart into a saved customer cart once and caps to available stock', function (): void {
    storefrontPageProduct();
    $v = DB::table('variants')->first();
    DB::table('stock_levels')->insert(['variant_id' => $v->id, 'vendor_id' => $v->vendor_id, 'on_hand' => 3]);
    $user = User::factory()->create();
    $cart = DB::table('carts')->insertGetId(['user_id' => $user->id]);
    DB::table('cart_lines')->insert(['cart_id' => $cart, 'variant_id' => $v->id, 'qty' => 2, 'price_minor' => 1500]);
    $this->post('/cart', ['variant' => $v->public_id, 'qty' => 2, 'price' => 1500])->assertRedirect('/cart');
    Auth::login($user);
    $this->get('/checkout')->assertInertia(fn (Assert $p) => $p->where('cart.count', 3)->where('subtotal', 4500));
    expect(DB::table('carts')->where('status', 'merged')->count())->toBe(1);
    $this->delete('/cart/'.DB::table('cart_lines')->where('cart_id', $cart)->value('id'))->assertRedirect('/cart');
    $this->get('/checkout')->assertRedirect('/cart');
});

it('places once, validates shipping and settles holds exactly once', function (string $outcome, int $remaining): void {
    config(['cart.simulator' => true]);
    storefrontPageProduct();
    $v = DB::table('variants')->first();
    DB::table('stock_levels')->insert(['variant_id' => $v->id, 'vendor_id' => $v->vendor_id, 'on_hand' => 5]);
    $user = User::factory()->create();
    $this->actingAs($user);
    $address = DB::table('addresses')->insertGetId(['recipient_name' => 'Demo', 'phone' => '+60123456789', 'line1' => '10 Jalan Contoh', 'city' => 'Kangar', 'postcode' => '01000', 'state' => 'perlis', 'user_id' => $user->id, 'zone_code' => 'peninsular', 'is_default' => true]);
    $this->post('/cart', ['variant' => $v->public_id, 'price' => 1500, 'qty' => 2])->assertRedirect('/cart');
    $this->get('/checkout')->assertInertia(fn (Assert $p) => $p->where("quotes.$address.ready", false));
    DB::table('demo_rates')->insert(['vendor_id' => $v->vendor_id, 'zone' => 'peninsular', 'fee' => 800]);
    $page = $this->get('/checkout')->assertOk()->viewData('page');
    $quote = $page['props']['quotes'][$address];
    expect($quote['total'])->toBe(3800);
    $data = ['key' => $page['props']['checkoutKey'], 'token' => $quote['token'], 'address' => $address];
    $this->postJson('/checkout', ['token' => str_repeat('a', 64)] + $data)->assertStatus(409);
    $rates = DB::table('demo_rates')->where('vendor_id', $v->vendor_id);
    $rates->update(['fee' => 801]);
    $this->postJson('/checkout', $data)->assertConflict();
    $rates->update(['fee' => 800]);
    $id = $this->postJson('/checkout', $data)->assertOk()->json('id');
    $this->postJson('/checkout', $data)->assertJson(['id' => $id]);
    expect(DB::table('stock_levels')->value('reserved'))->toBe(2);
    $url = "/orders/$id/payment";
    $this->actingAs(User::factory()->create())->postJson($url, ['attempt' => (string) Str::uuid(), 'scenario' => 'approve'])->assertNotFound();
    $this->actingAs($user)->postJson($url, ['attempt' => (string) Str::uuid(), 'scenario' => 'decline'])->assertOk();
    $payment = ['attempt' => (string) Str::uuid(), 'scenario' => $outcome];
    $this->postJson($url, $payment)->assertOk();
    $this->postJson($url, $payment)->assertOk();
    if ($outcome === 'wait') {
        $this->travel(16)->minutes();
        $this->artisan('demo:expire')->assertSuccessful();
        expect(DB::table('stock_levels')->value('reserved'))->toBe(2);
        $this->travel(15)->minutes();
        $this->artisan('demo:expire')->assertSuccessful();
    }
    expect(DB::table('stock_levels')->value('reserved'))->toBe(0)
        ->and(DB::table('stock_levels')->value('on_hand'))->toBe($remaining)
        ->and(DB::table('demo_movements')->count())->toBe(2);
    $this->get('/orders')->assertOk()->assertInertia(fn (Assert $p) => $p
        ->where('canViewOrders', true)
        ->where('orders.0.id', $id)
        ->has('orders.0.created_at'));
    $this->actingAs(User::factory()->create())->get('/orders')->assertInertia(fn (Assert $p) => $p->has('orders', 0));
    config(['cart.simulator' => false]);
    $this->get('/cart')->assertInertia(fn (Assert $p) => $p->where('canViewOrders', false));
})->with([['approve', 3], ['cancel', 5], ['wait', 5], ['fail', 5]]);
