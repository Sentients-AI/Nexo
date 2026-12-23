<?php

declare(strict_types=1);

use App\Modules\Catalogue\Application\Queries\VendorProducts;
use App\Modules\Identity\Domain\User;
use App\Modules\Identity\Filament\StaffUser;
use App\Modules\Vendors\Application\ResolveVendorContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->vendorId = DB::table('vendors')->insertGetId(['name' => 'Book Shop', 'slug' => 'books', 'status' => 'approved']);
    $this->otherVendorId = DB::table('vendors')->insertGetId(['name' => 'Other Shop', 'slug' => 'other', 'status' => 'approved']);
    $category = DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(), 'slug' => 'books',
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
    ]);
    $this->ownProduct = (string) Str::ulid();
    $this->otherProduct = (string) Str::ulid();
    foreach ([[$this->ownProduct, $this->vendorId, 'Own draft'], [$this->otherProduct, $this->otherVendorId, 'Other draft']] as [$id, $vendor, $title]) {
        DB::table('products')->insert([
            'public_id' => $id, 'vendor_id' => $vendor, 'category_id' => $category,
            'slug' => $id, 'title' => $title, 'description' => 'Description', 'status' => 'draft',
        ]);
    }
});

function insertProductReader(User $user, int $vendor, string $role): int
{
    return DB::table('vendor_members')->insertGetId(['vendor_id' => $vendor, 'user_id' => $user->id, 'role' => $role]);
}

it('lets an owner or manager read their own products through every localized vendor route', function (string $role, string $prefix): void {
    $user = User::factory()->create();
    insertProductReader($user, $this->vendorId, $role);
    $this->actingAs($user)->get($prefix.'/vendor/products?vendor_id='.$this->otherVendorId)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Vendor/Products')
            ->where('products', [[
                'title' => 'Own draft', 'status' => 'draft',
                'href' => url($prefix.'/vendor/products/'.$this->ownProduct),
            ]]));
    $this->get($prefix.'/vendor/products/'.$this->ownProduct.'?vendor_id='.$this->otherVendorId)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('product.title', 'Own draft')->missing('product.vendor_id')
            ->where('alternates.ar', url('/ar/vendor/products/'.$this->ownProduct)));
    $this->get($prefix.'/vendor/products/'.$this->otherProduct)->assertNotFound();
    $this->get($prefix.'/vendor/products/'.Str::ulid())->assertNotFound();
})->with(['owner', 'manager'])->with(['', '/ar', '/ms']);

it('rejects disallowed and missing memberships on both index and detail', function (string $role): void {
    $user = User::factory()->create();
    if ($role !== 'customer') {
        insertProductReader($user, $this->vendorId, $role);
    }
    $this->actingAs($user)->get('/vendor/products')->assertForbidden();
    $this->get('/vendor/products/'.$this->ownProduct)->assertForbidden();
})->with(['fulfilment', 'finance', 'support', 'customer']);

it('refuses an unverified member, a storefront staff actor and an admin-panel session', function (string $actor): void {
    $user = $actor === 'unverified'
        ? User::factory()->unverified()->create()
        : User::factory()->create(['platform_role' => 'admin']);
    if ($actor === 'unverified') {
        insertProductReader($user, $this->vendorId, 'owner');
    }
    if ($actor === 'panel') {
        $this->actingAs(StaffUser::findOrFail($user->id), 'staff');
    } else {
        $this->actingAs($user, 'web');
    }

    $this->get('/vendor/products')->assertForbidden();
    $this->get('/vendor/products/'.$this->ownProduct)->assertForbidden();
})->with(['unverified', 'staff', 'panel']);

it('redirects a guest to the sign-in page in the requested locale', function (): void {
    $this->get('/ar/vendor/products/'.$this->ownProduct)->assertRedirect('/ar/login');
});

it('denies the next request after deactivation and rejects the previously resolved context', function (): void {
    $user = User::factory()->create();
    $member = insertProductReader($user, $this->vendorId, 'manager');
    $context = app(ResolveVendorContext::class)->handle($user->id);
    expect($context)->not->toBeNull();
    $this->actingAs($user)->get('/vendor/products/'.$this->ownProduct)->assertOk();

    DB::table('vendor_members')->where('id', $member)->update(['status' => 'deactivated', 'deactivated_at' => now()]);
    $this->get('/vendor/products')->assertForbidden();
    $this->get('/vendor/products/'.$this->ownProduct)->assertForbidden();

    expect(fn () => app(VendorProducts::class)->find($context, $this->ownProduct))->toThrow(AuthorizationException::class);
    expect(fn () => app(VendorProducts::class)->list(null, 1))->toThrow(AuthorizationException::class);
});

it('checks vendor state independently of the membership', function (string $status, int $expected): void {
    DB::table('vendors')->where('id', $this->vendorId)->update(['status' => $status]);
    $user = User::factory()->create();
    insertProductReader($user, $this->vendorId, 'owner');
    $this->actingAs($user)->get('/vendor/products')->assertStatus($expected);
})->with([['pending', 200], ['suspended', 403]]);

it('re-encodes uploads and restricts private previews and deletion to the owning vendor', function (string $role): void {
    $disk = Storage::fake('product-images');
    $user = User::factory()->create();
    insertProductReader($user, $this->vendorId, $role);
    $base = '/ms/vendor/products/'.$this->ownProduct;
    $other = '/ms/vendor/products/'.$this->otherProduct.'/images';
    $this->actingAs($user)->post($other, ['image' => UploadedFile::fake()->image('bad.jpg')])->assertNotFound();
    $this->post($base.'/images', ['image' => UploadedFile::fake()->image('one.jpg', 1800, 900), 'vendor_id' => $this->otherVendorId])->assertRedirect($base);
    $row = DB::table('product_images')->sole();
    expect($row->vendor_id)->toBe($this->vendorId)->and($row->width)->toBe(1600)->and($row->height)->toBe(800)
        ->and(getimagesizefromstring($disk->get($row->path))[2])->toBe(IMAGETYPE_WEBP);
    $url = $base.'/images/'.$row->path;
    $this->get($base)->assertInertia(fn (Assert $page) => $page->where('images.0', url($url)));
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get($other.'/'.$row->path)->assertNotFound();
    $this->delete($other.'/'.$row->path)->assertNotFound();
    $public = '/product-images/'.$this->ownProduct.'/'.$row->path;
    $this->get($public)->assertNotFound();
    DB::table('products')->where('id', $row->product_id)->update(['status' => 'active']);
    DB::table('variants')->insert(['public_id' => (string) Str::ulid(), 'vendor_id' => $this->vendorId,
        'product_id' => $row->product_id, 'price_minor' => 150, 'sku' => 'PHOTO', 'weight_grams' => 100, 'is_active' => true]);
    $this->get($public)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get('/products/'.$this->ownProduct)->assertInertia(fn (Assert $page) => $page->where('productImages.'.$this->ownProduct.'.0', $public));
    DB::table('products')->where('id', $row->product_id)->update(['blocked_at' => now()]);
    $this->get($public)->assertNotFound();
    $this->get($base)->assertInertia(fn (Assert $page) => $page->where('uploadHref', null));
    $this->delete($url)->assertForbidden();
    DB::table('products')->where('id', $row->product_id)->update(['blocked_at' => null]);
    $this->post($base.'/images', ['image' => UploadedFile::fake()->image('two.png')])->assertRedirect($base);
    $this->delete($url)->assertRedirect($base);
    expect(DB::table('product_images')->sole()->position)->toBe(1);
    $this->get($url)->assertNotFound();
})->with(['owner', 'manager']);

it('rejects invalid images, oversized files and excess gallery entries', function (): void {
    Storage::fake('product-images');
    $user = User::factory()->create();
    insertProductReader($user, $this->vendorId, 'owner');
    $url = '/vendor/products/'.$this->ownProduct.'/images';
    $this->actingAs($user);
    foreach ([UploadedFile::fake()->createWithContent('bad.jpg', 'not an image'), UploadedFile::fake()->image('large.jpg')->size(2049), UploadedFile::fake()->image('wide.jpg', 6001, 10)] as $file) {
        $this->post($url, ['image' => $file])->assertSessionHasErrors('image');
    }
    for ($i = 0; $i < 6; $i++) {
        $this->post($url, ['image' => UploadedFile::fake()->image('valid.jpg')])->assertSessionDoesntHaveErrors();
    }
    $this->post($url, ['image' => UploadedFile::fake()->image('extra.jpg')])->assertSessionHasErrors('image');
    expect(DB::table('product_images')->count())->toBe(6);
});

it('denies image changes to non-managers and to vendors without write access', function (string $role, string $status): void {
    Storage::fake('product-images');
    $user = User::factory()->create();
    insertProductReader($user, $this->vendorId, $role);
    DB::table('vendors')->where('id', $this->vendorId)->update(['status' => $status]);
    DB::table('products')->where('vendor_id', $this->vendorId)->update(['status' => 'active']);
    $url = '/ar/vendor/products/'.$this->ownProduct.'/images';
    $this->actingAs($user)->post($url, ['image' => UploadedFile::fake()->image('valid.jpg')])->assertForbidden();
    $this->delete($url.'/'.str_repeat('a', 40).'.webp')->assertForbidden();
    expect(DB::table('product_images')->count())->toBe(0);
})->with([['support', 'approved'], ['manager', 'suspended'], ['owner', 'pending']]);

it('enforces product image ownership, dimensions and position on raw writes', function (): void {
    $row = ['product_id' => DB::table('products')->where('public_id', $this->ownProduct)->value('id'),
        'vendor_id' => $this->vendorId, 'path' => 'one.webp', 'position' => 1, 'width' => 20, 'height' => 20];
    DB::table('product_images')->insert($row);
    foreach ([['vendor_id' => $this->otherVendorId, 'position' => 2], ['position' => 7], ['position' => 2, 'width' => 0], ['position' => 1]] as $change) {
        expect(fn () => DB::table('product_images')->insert($change + ['path' => 'two.webp'] + $row))->toThrow(QueryException::class);
    }
});

it('scopes the dashboard, shipping data and filters to the current membership', function (string $role, bool $shipping): void {
    config(['cart.simulator' => true]);
    $viewer = User::factory()->create();
    $buyer = User::factory()->create();
    $member = insertProductReader($viewer, $this->vendorId, $role);
    $id = (string) Str::uuid();
    DB::table('demo_orders')->insert([
        'id' => $id, 'user_id' => $buyer->id, 'checkout_key' => (string) Str::uuid(),
        'address' => 'Demo street', 'status' => 'paid', 'total' => 9900,
        'created_at' => '2026-12-20 18:30:00', 'expires_at' => '2026-12-20 18:45:00',
    ]);
    foreach ([$this->vendorId, $this->otherVendorId] as $vendor) {
        DB::table('demo_vendor_orders')->insert([
            'vendor_id' => $vendor, 'order_id' => $id, 'status' => 'awaiting_fulfilment',
            'snapshot' => json_encode(['goods' => $vendor === $this->vendorId ? 1000 : 7300,
                'fee' => 800, 'lines' => [['sku' => $vendor === $this->vendorId ? 'OWN' : 'OTHER']]], JSON_THROW_ON_ERROR),
        ]);
    }
    $this->actingAs($viewer)->get('/vendor?vendor_id='.$this->otherVendorId)
        ->assertOk()->assertInertia(fn (Assert $p) => $p->component('Vendor/Orders')
        ->where('dashboard', true)->where('counts.awaiting_fulfilment', 1)
        ->has('orders', 1)->where('orders.0.total', 1800)->where('orders.0.address', null)
        ->where('orders.0.lines.0.sku', 'OWN')->missing('orders.0.order_id'));
    $this->get('/ms/vendor/orders?from=2026-12-21&to=2026-12-21&status=awaiting_fulfilment')
        ->assertInertia(fn (Assert $p) => $p->has('orders', 1)
            ->where('orders.0.address', $shipping ? 'Demo street' : null));
    $this->get('/ar/vendor/orders?status=cancelled')->assertInertia(fn (Assert $p) => $p->has('orders', 0));
    $this->get('/vendor/orders?to=2026-12-20')->assertInertia(fn (Assert $p) => $p->has('orders', 0));
    DB::table('vendor_members')->where('id', $member)->update(['status' => 'deactivated', 'deactivated_at' => now()]);
    $this->get('/vendor/orders')->assertForbidden();
})->with([['manager', true], ['fulfilment', true], ['support', false], ['finance', false]]);

it('does not expose the demo order list outside the simulator', function (): void {
    $viewer = User::factory()->create();
    insertProductReader($viewer, $this->vendorId, 'owner');
    $this->get('/vendor/orders')->assertRedirect('/login');
    $this->actingAs($viewer)->get('/vendor/orders')->assertNotFound();
});

it('ships and refunds independently with one stock return and a customer-visible history', function (): void {
    config(['cart.simulator' => true]);
    $customer = User::factory()->create();
    $manager = User::factory()->create();
    $worker = User::factory()->create();
    $other = User::factory()->create();
    insertProductReader($manager, $this->vendorId, 'manager');
    insertProductReader($worker, $this->vendorId, 'fulfilment');
    insertProductReader($other, $this->otherVendorId, 'owner');
    $id = (string) Str::uuid();
    DB::table('demo_orders')->insert(['id' => $id, 'user_id' => $customer->id, 'checkout_key' => (string) Str::uuid(), 'address' => 'Demo street', 'status' => 'paid', 'total' => 3600, 'expires_at' => now()]);
    foreach ([$this->vendorId, $this->otherVendorId] as $vendor) {
        $variant = DB::table('variants')->insertGetId(['vendor_id' => $vendor, 'product_id' => DB::table('products')->where('vendor_id', $vendor)->value('id'), 'public_id' => (string) Str::ulid(), 'sku' => 'SKU-'.$vendor, 'price_minor' => 1000, 'weight_grams' => 50]);
        DB::table('stock_levels')->insert(['variant_id' => $variant, 'vendor_id' => $vendor, 'on_hand' => 2]);
        DB::table('demo_holds')->insert(['order_id' => $id, 'variant_id' => $variant, 'qty' => 1, 'status' => 'consumed']);
        DB::table('demo_vendor_orders')->insert(['order_id' => $id, 'vendor_id' => $vendor, 'status' => 'awaiting_fulfilment', 'snapshot' => json_encode(['goods' => 1000, 'fee' => 800, 'lines' => []], JSON_THROW_ON_ERROR)]);
    }
    $url = '/vendor/orders';
    $token = fn (User $user) => $this->actingAs($user)->get($url)->assertOk()->viewData('page')['props']['orders'][0]['token'];
    $first = $token($manager);
    $cancel = ['token' => $first, 'status' => 'cancelled', 'reason' => 'Damaged stock'];
    $this->actingAs($other)->postJson($url, $cancel)->assertNotFound();
    $this->actingAs($worker)->postJson($url, $cancel)->assertForbidden();
    $this->actingAs($manager)->postJson($url, ['token' => $first, 'status' => 'cancelled'])->assertUnprocessable();
    $this->postJson($url, $cancel)->assertOk();
    $this->postJson($url, $cancel)->assertStatus(409);
    $second = $token($other);
    $ship = ['status' => 'shipped', 'carrier' => 'Demo Post', 'tracking' => 'T123'];
    $this->postJson($url, ['token' => $second] + $ship)->assertStatus(409);
    $this->postJson($url, ['token' => $second, 'status' => 'processing'])->assertOk();
    $processing = $token($other);
    $this->postJson($url, ['token' => $processing, 'status' => 'shipped'])->assertUnprocessable();
    $this->postJson($url, ['token' => $processing] + $ship)->assertOk();
    $this->postJson($url, ['token' => $processing] + $cancel)->assertStatus(409);
    expect(DB::table('demo_refunds')->count())->toBe(1)
        ->and(DB::table('demo_refunds')->value('amount'))->toBe(1800)
        ->and(DB::table('stock_levels')->where('vendor_id', $this->vendorId)->value('on_hand'))->toBe(3)
        ->and(DB::table('stock_levels')->where('vendor_id', $this->otherVendorId)->value('on_hand'))->toBe(2)
        ->and(DB::table('demo_fulfilment_events')->count())->toBe(3);
    $this->actingAs($customer)->get('/orders')->assertInertia(fn (Assert $p) => $p->where('orders.0.status', 'paid')
        ->where('orders.0.stores', fn ($stores) => collect($stores)->firstWhere('status', 'shipped')['events'][1]['tracking'] === 'T123'
            && collect($stores)->firstWhere('status', 'cancelled')['refund'] === 1800));
});

it('preserves the first delivery confirmation and leaves sibling shipments unchanged', function (string $actor): void {
    config(['cart.simulator' => true]);
    $this->freezeTime();
    $customer = User::factory()->create();
    $seller = User::factory()->create();
    $support = User::factory()->create();
    $other = User::factory()->create();
    insertProductReader($seller, $this->vendorId, 'fulfilment');
    insertProductReader($support, $this->vendorId, 'support');
    insertProductReader($other, $this->otherVendorId, 'manager');
    $id = (string) Str::uuid();
    DB::table('demo_orders')->insert(['id' => $id, 'user_id' => $customer->id, 'checkout_key' => (string) Str::uuid(), 'address' => 'Demo street', 'status' => 'paid', 'total' => 3600, 'expires_at' => now()]);
    foreach ([$this->vendorId, $this->otherVendorId] as $vendor) {
        $key = ['order_id' => $id, 'vendor_id' => $vendor];
        DB::table('demo_vendor_orders')->insert($key + ['status' => 'shipped', 'snapshot' => json_encode(['shop' => "Shop $vendor", 'goods' => 1000, 'fee' => 800, 'lines' => []], JSON_THROW_ON_ERROR)]);
        DB::table('demo_fulfilment_events')->insert($key + ['previous' => 'processing', 'status' => 'shipped', 'user_id' => $seller->id, 'carrier' => 'Demo', 'tracking' => 'T123', 'created_at' => $vendor === $this->vendorId ? now()->subDays(10)->addSecond() : now()]);
    }
    $url = '/vendor/orders';
    $shop = $this->actingAs($seller)->get($url)->assertOk()->viewData('page')['props']['orders'][0];
    $stores = $this->actingAs($customer)->get('/orders')->assertOk()->viewData('page')['props']['orders'][0]->stores;
    $shipment = collect($stores)->firstWhere('shop', "Shop $this->vendorId");
    $sibling = collect($stores)->firstWhere('shop', "Shop $this->otherVendorId");
    expect($shop['events'])->toEqual($shipment['events'])
        ->and($shop['events'][0]['time'])->toBe(now()->subDays(10)->addSecond()->toIso8601String())
        ->and($shop['events'][0])->not->toHaveKey('user_id')
        ->and($shop['autoConfirmAt'])->toBe(now()->addSecond()->toIso8601String())
        ->and($shipment['autoConfirmAt'])->toBe($shop['autoConfirmAt'])
        ->and($sibling['autoConfirmAt'])->toBe(now()->addDays(10)->toIso8601String());
    $buyer = ['token' => $shipment['deliveryToken']];
    $delivery = ['token' => $shop['deliveryToken'], 'status' => 'delivered'];
    $this->actingAs($other)->postJson('/orders/delivery', $buyer)->assertNotFound();
    $this->postJson($url, $delivery)->assertNotFound();
    $this->actingAs($support)->postJson($url, $delivery)->assertForbidden();
    $this->artisan('demo:expire')->assertSuccessful();
    expect(DB::table('demo_deliveries')->count())->toBe(0);
    if ($actor === 'buyer') {
        $this->actingAs($customer)->postJson('/orders/delivery', $buyer)->assertOk();
    }
    if ($actor === 'vendor') {
        $this->actingAs($seller)->postJson($url, $delivery)->assertOk();
    }
    $this->travel(1)->seconds();
    $this->artisan('demo:expire')->assertSuccessful();
    $record = DB::table('demo_deliveries')->sole();
    expect($record->actor)->toBe($actor)->and($record->vendor_id)->toBe($this->vendorId)
        ->and($record->user_id)->toBe(match ($actor) {
            'buyer' => $customer->id,'vendor' => $seller->id,default => null
        });
    $this->travel(1)->minutes();
    $this->actingAs($seller)->postJson($url, $delivery)->assertOk();
    $this->actingAs($customer)->postJson('/orders/delivery', $buyer)->assertOk();
    expect(DB::table('demo_deliveries')->sole())->toEqual($record)
        ->and(DB::table('demo_vendor_orders')->where('vendor_id', $this->otherVendorId)->value('status'))->toBe('shipped')
        ->and(DB::table('demo_orders')->value('status'))->toBe('paid')
        ->and(DB::table('demo_movements')->count())->toBe(0)
        ->and(DB::table('demo_refunds')->count())->toBe(0);
    $this->actingAs($seller)->get($url)->assertInertia(fn (Assert $p) => $p->where('orders.0.delivery.actor', $actor)->has('orders.0.delivery.time')->where('orders.0.autoConfirmAt', null)->missing('orders.0.deliveryToken'));
})->with(['buyer', 'vendor', 'system']);

it('limits demo returns to delivered units and credits only received goods once', function (): void {
    config(['cart.simulator' => true]);
    $this->travelTo(now()->startOfSecond());
    $customer = User::factory()->create();
    $worker = User::factory()->create();
    $support = User::factory()->create();
    $other = User::factory()->create();
    $vendor = $this->vendorId;
    insertProductReader($worker, $vendor, 'fulfilment');
    insertProductReader($support, $vendor, 'support');
    insertProductReader($other, $this->otherVendorId, 'manager');
    $id = (string) Str::uuid();
    $key = ['order_id' => $id, 'vendor_id' => $vendor];
    DB::table('demo_orders')->insert(['id' => $id, 'user_id' => $customer->id, 'checkout_key' => (string) Str::uuid(), 'address' => 'Demo street', 'status' => 'paid', 'total' => 3800, 'expires_at' => now()]);
    $variant = DB::table('variants')->insertGetId(['vendor_id' => $vendor, 'product_id' => DB::table('products')->where('vendor_id', $vendor)->value('id'), 'public_id' => (string) Str::ulid(), 'sku' => 'SKU-'.$vendor, 'price_minor' => 1500, 'weight_grams' => 50]);
    DB::table('stock_levels')->insert(['variant_id' => $variant, 'vendor_id' => $vendor, 'on_hand' => 2]);
    DB::table('demo_holds')->insert(['order_id' => $id, 'variant_id' => $variant, 'qty' => 3, 'status' => 'consumed']);
    $line = ['qty' => 3, 'price' => 1000, 'title' => 'Book', 'sku' => 'SKU-'.$vendor, 'variant' => 'Red'];
    DB::table('demo_vendor_orders')->insert($key + ['status' => 'delivered', 'snapshot' => json_encode(['shop' => 'Book Shop', 'goods' => 3000, 'fee' => 800, 'lines' => [$line]], JSON_THROW_ON_ERROR)]);
    DB::table('demo_deliveries')->insert($key + ['actor' => 'buyer', 'user_id' => $customer->id, 'confirmed_at' => now()->subDays(7)]);
    $request = ['qty' => 3, 'reason' => 'Damaged', 'status' => 'requested'];
    expect(fn () => DB::table('demo_returns')->insert(['vendor_id' => $this->otherVendorId, 'line_no' => 0] + $key + $request))->toThrow(QueryException::class);
    expect(fn () => DB::table('demo_returns')->insert(['qty' => 0] + $key + $request + ['line_no' => 0]))->toThrow(QueryException::class);
    $buyer = fn () => $this->actingAs($customer)->get('/orders')->assertOk()->viewData('page')['props']['orders'][0]->stores->first()['returnLines'][0];
    $history = fn (User $user) => $this->actingAs($user)->get('/vendor/orders')->assertOk()->viewData('page')['props']['orders'][0]['returnLines'][0]['history'];
    $url = '/orders/returns';
    $seller = '/vendor/orders/returns';
    $request['token'] = $buyer()['token'];
    $this->actingAs($other)->postJson($url, $request)->assertNotFound();
    $this->actingAs($customer)->postJson($url, ['qty' => 4] + $request)->assertUnprocessable();
    $this->postJson($url, $request)->assertOk();
    $this->postJson($url, $request)->assertConflict();
    $decision = ['token' => $history($support)[0]['token'], 'status' => 'approved'];
    $this->actingAs($other)->postJson($seller, $decision)->assertNotFound();
    $this->actingAs($worker)->postJson($seller, $decision)->assertForbidden();
    $this->actingAs($support)->postJson($seller, ['status' => 'rejected'] + $decision)->assertUnprocessable();
    $this->postJson($seller, ['status' => 'rejected', 'reason' => 'Missing details'] + $decision)->assertOk();
    $request['token'] = $buyer()['token'];
    $this->postJson($url, $request)->assertOk();
    $decision['token'] = $history($support)[1]['token'];
    $this->postJson($seller, $decision)->assertOk();
    $this->postJson($seller, $decision)->assertConflict();
    $receipt = ['token' => $history($worker)[1]['token'], 'status' => 'closed', 'received' => 2, 'resellable' => 1, 'amount' => 99999];
    $this->actingAs($support)->postJson($seller, $receipt)->assertForbidden();
    $this->actingAs($worker)->postJson($seller, ['resellable' => 3] + $receipt)->assertUnprocessable();
    $this->postJson($seller, ['received' => 4] + $receipt)->assertUnprocessable();
    $this->postJson($seller, $receipt)->assertOk();
    $this->postJson($seller, $receipt)->assertConflict();
    expect(DB::table('demo_refunds')->sole()->amount)->toBe(2000)
        ->and(DB::table('stock_levels')->where('variant_id', $variant)->value('on_hand'))->toBe(3)
        ->and(DB::table('demo_movements')->sole()->on_hand_delta)->toBe(1)
        ->and($buyer()['remaining'])->toBe(1);
    $request['token'] = $buyer()['token'];
    $this->postJson($url, $request)->assertUnprocessable();
    $this->travel(1)->seconds();
    $this->postJson($url, ['qty' => 1] + $request)->assertConflict();
    expect($buyer()['token'])->toBeNull();
});

it('queues each store order once by oldest outstanding return and checks the queue permission', function (): void {
    config(['cart.simulator' => true]);
    $seller = User::factory()->create();
    $buyer = User::factory()->create();
    $support = User::factory()->create();
    insertProductReader($seller, $this->vendorId, 'manager');
    insertProductReader($support, $this->vendorId, 'support');
    foreach ([1, 2] as $number) {
        $id = (string) Str::uuid();
        DB::table('demo_orders')->insert(['id' => $id, 'user_id' => $buyer->id, 'checkout_key' => (string) Str::uuid(), 'address' => 'Demo', 'status' => 'paid', 'total' => 6000, 'expires_at' => now()]);
        foreach ([$this->vendorId, $this->otherVendorId] as $vendor) {
            $key = ['order_id' => $id, 'vendor_id' => $vendor];
            $line = ['title' => "Book $number", 'sku' => 'Book', 'qty' => 3, 'price' => 1000];
            $snapshot = ['shop' => 'Books', 'goods' => 3000, 'fee' => 0, 'lines' => [$line]];
            DB::table('demo_vendor_orders')->insert($key + ['status' => 'delivered', 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
            DB::table('demo_deliveries')->insert($key + ['actor' => 'system', 'confirmed_at' => now()->subDays(4)]);
            $request = $key + ['line_no' => 0, 'qty' => 1, 'reason' => 'Damaged', 'updated_at' => now()->subDays($number)];
            DB::table('demo_returns')->insert($request + ['status' => $vendor === $this->vendorId ? 'requested' : 'approved']);
            if ($vendor === $this->vendorId && $number === 1) {
                DB::table('demo_returns')->insert($request + ['status' => 'requested']);
            }
        }
    }
    $this->actingAs($seller)->get('/vendor')->assertInertia(fn (Assert $p) => $p
        ->where('returnCounts.requested', 2)->where('returnCounts.approved', 0));
    $this->get('/vendor/orders?returns=requested')->assertInertia(fn (Assert $p) => $p
        ->has('orders', 2)->where('orders.0.lines.0.title', 'Book 2')->where('filters.returns', 'requested'));
    $this->get('/vendor/orders?returns=approved')->assertInertia(fn (Assert $p) => $p->has('orders', 0));
    $this->actingAs($support)->get('/vendor/orders?returns=approved')->assertForbidden();
    $this->get('/ms/vendor/orders?returns=requested')->assertInertia(fn (Assert $p) => $p->missing('returnCounts.approved'));
    $this->getJson('/vendor/orders?returns=unknown')->assertUnprocessable();
});

it('filters the signed-in buyer’s return history before pagination without duplicating mixed orders', function (): void {
    config(['cart.simulator' => true]);
    $buyer = User::factory()->create();
    $other = User::factory()->create();
    $vendor = $this->vendorId;
    $mixed = (string) Str::uuid();
    foreach (range(0, 11) as $index) {
        $id = $index === 0 ? $mixed : (string) Str::uuid();
        $key = ['order_id' => $id, 'vendor_id' => $vendor];
        DB::table('demo_orders')->insert([
            'id' => $id, 'user_id' => $index === 11 ? $other->id : $buyer->id,
            'checkout_key' => (string) Str::uuid(), 'address' => 'Demo', 'status' => 'paid',
            'total' => 2000, 'expires_at' => now(), 'created_at' => now()->subMinutes($index),
        ]);
        $line = ['title' => 'Book', 'sku' => 'Book', 'qty' => 2, 'price' => 1000];
        $snapshot = ['shop' => 'Books', 'goods' => 2000, 'fee' => 0, 'lines' => [$line]];
        DB::table('demo_vendor_orders')->insert($key + ['status' => 'delivered', 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
        DB::table('demo_deliveries')->insert($key + ['actor' => 'system', 'confirmed_at' => now()]);
        $request = $key + ['line_no' => 0, 'qty' => 1, 'reason' => 'Damaged'];
        DB::table('demo_returns')->insert($request + ['status' => $index === 10 ? 'approved' : 'requested']);
        if ($index === 0 || $index === 11) {
            DB::table('demo_returns')->insert($request + ['status' => 'rejected', 'rejection' => 'Missing details']);
        }
    }
    $this->actingAs($buyer)->get('/ms/orders?returns=open')->assertInertia(fn (Assert $p) => $p
        ->where('returnFilter', 'open')->has('orders', 10)->where('orders.0.id', $mixed)
        ->where('next', fn ($url) => str_contains($url, '/ms/orders?returns=open&page=2')));
    $this->get('/ms/orders?returns=open&page=2')->assertInertia(fn (Assert $p) => $p
        ->has('orders', 1)->where('next', null));
    $this->get('/ar/orders?returns=resolved')->assertInertia(fn (Assert $p) => $p
        ->where('returnFilter', 'resolved')->has('orders', 1)->where('orders.0.id', $mixed));
    $this->getJson('/orders?returns=invalid')->assertUnprocessable();
});

it('serializes buyer cancellation with processing and refunds only the selected store once', function (): void {
    config(['cart.simulator' => true]);
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $seller = User::factory()->create();
    $second = User::factory()->create();
    insertProductReader($seller, $this->vendorId, 'manager');
    insertProductReader($second, $this->otherVendorId, 'manager');
    $id = (string) Str::uuid();
    DB::table('demo_orders')->insert(['id' => $id, 'user_id' => $customer->id, 'checkout_key' => (string) Str::uuid(), 'address' => 'Demo street', 'status' => 'paid', 'total' => 3600, 'expires_at' => now()]);
    foreach ([$this->vendorId, $this->otherVendorId] as $vendor) {
        $variant = DB::table('variants')->insertGetId(['vendor_id' => $vendor, 'product_id' => DB::table('products')->where('vendor_id', $vendor)->value('id'), 'public_id' => (string) Str::ulid(), 'sku' => 'SKU-'.$vendor, 'price_minor' => 1500, 'weight_grams' => 50]);
        DB::table('stock_levels')->insert(['variant_id' => $variant, 'vendor_id' => $vendor, 'on_hand' => 2]);
        DB::table('demo_holds')->insert(['order_id' => $id, 'variant_id' => $variant, 'qty' => 1, 'status' => 'consumed']);
        $snapshot = ['shop' => "Shop $vendor", 'goods' => 1000, 'fee' => 800, 'lines' => []];
        DB::table('demo_vendor_orders')->insert(['order_id' => $id, 'vendor_id' => $vendor, 'status' => 'awaiting_fulfilment', 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
    }
    $url = '/ms/orders/cancel-store';
    $vendorUrl = '/vendor/orders';
    $start = fn (User $user) => ['status' => 'processing', 'token' => $this->actingAs($user)->get($vendorUrl)->assertOk()->viewData('page')['props']['orders'][0]['token']];
    $firstStart = $start($seller);
    $secondStart = $start($second);
    $stores = $this->actingAs($customer)->get('/orders')->assertOk()->viewData('page')['props']['orders'][0]->stores;
    $token = $stores->firstWhere('shop', "Shop $this->vendorId")['cancelToken'];
    $sibling = $stores->firstWhere('shop', "Shop $this->otherVendorId")['cancelToken'];
    $cancel = ['token' => $token, 'reason' => 'Wrong size', 'amount' => 1, 'vendor_id' => $this->otherVendorId];
    $this->postJson($url, ['token' => $token, 'reason' => '  '])->assertUnprocessable();
    $this->postJson($url, ['token' => $firstStart['token']] + $cancel)->assertNotFound();
    $this->actingAs($other)->postJson($url, $cancel)->assertNotFound();
    $this->actingAs($customer)->postJson($url, $cancel)->assertOk()->assertJsonPath('id', $id);
    $this->postJson($url, $cancel)->assertConflict();
    $this->actingAs($seller)->postJson($vendorUrl, $firstStart)->assertConflict();
    $this->get($vendorUrl)->assertInertia(fn (Assert $p) => $p->where('orders.0.events.0.reason', 'Wrong size')->where('orders.0.refund', 1800));
    $this->actingAs($second)->postJson($vendorUrl, $secondStart)->assertOk();
    $this->actingAs($customer)->postJson('/ar/orders/cancel-store', ['token' => $sibling] + $cancel)->assertConflict();
    $this->get('/orders')->assertInertia(fn (Assert $p) => $p->where('orders.0.status', 'paid')
        ->where('orders.0.stores.0.cancelToken', null)->where('orders.0.stores.1.cancelToken', null));
    $refund = DB::table('demo_refunds')->sole();
    expect($refund->vendor_id)->toBe($this->vendorId)
        ->and($refund->amount)->toBe(1800)
        ->and(DB::table('demo_fulfilment_events')->where('status', 'cancelled')->sole()->user_id)->toBe($customer->id)
        ->and(DB::table('demo_movements')->sole()->on_hand_delta)->toBe(1)
        ->and(DB::table('stock_levels')->where('vendor_id', $this->vendorId)->value('on_hand'))->toBe(3)
        ->and(DB::table('stock_levels')->where('vendor_id', $this->otherVendorId)->value('on_hand'))->toBe(2)
        ->and(DB::table('demo_vendor_orders')->where('vendor_id', $this->otherVendorId)->value('status'))->toBe('processing');
});
