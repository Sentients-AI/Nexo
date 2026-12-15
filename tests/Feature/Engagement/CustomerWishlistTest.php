<?php

declare(strict_types=1);

use App\Modules\Engagement\Application\CustomerWishlist;
use App\Modules\Identity\Contracts\UserNotFound;
use App\Modules\Identity\Domain\User;
use App\Modules\Identity\Filament\StaffUser;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function wishlistProduct(int $vendorId, int $categoryId): array
{
    $publicId = (string) Str::ulid();
    $productId = DB::table('products')->insertGetId([
        'public_id' => $publicId,
        'vendor_id' => $vendorId,
        'category_id' => $categoryId,
        'slug' => $publicId,
        'title' => 'Notebook',
        'description' => 'A lined notebook.',
        'status' => 'active',
    ]);
    DB::table('variants')->insert([
        'public_id' => (string) Str::ulid(),
        'product_id' => $productId,
        'vendor_id' => $vendorId,
        'sku' => $publicId,
        'price_minor' => 1000,
        'weight_grams' => 100,
        'is_active' => true,
    ]);

    return [$productId, $publicId];
}

beforeEach(function (): void {
    $this->customer = User::factory()->create();
    $this->wishlist = app(CustomerWishlist::class);
    $this->vendorId = DB::table('vendors')->insertGetId(['name' => 'Books', 'slug' => 'books', 'status' => 'approved']);
    $this->categoryId = DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'slug' => 'books',
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
        'is_active' => true,
    ]);
});

it('saves and removes products idempotently for the specified customer only', function (): void {
    [$productId, $publicId] = wishlistProduct($this->vendorId, $this->categoryId);
    $other = User::factory()->create();

    expect($this->wishlist->add($this->customer->id, $publicId))->toBeTrue()
        ->and($this->wishlist->add($this->customer->id, $publicId))->toBeTrue()
        ->and($this->wishlist->page($other->id)['items'])->toBe([]);
    $this->assertDatabaseCount('wishlist_items', 1);

    $this->wishlist->remove($other->id, $publicId);
    $this->assertDatabaseHas('wishlist_items', ['customer_id' => $this->customer->id, 'product_id' => $productId]);

    $this->wishlist->add($other->id, $publicId);
    $this->wishlist->remove($this->customer->id, $publicId);
    $this->wishlist->remove($this->customer->id, $publicId);
    expect($this->wishlist->page($this->customer->id)['items'])->toBe([]);
    $this->assertDatabaseHas('wishlist_items', ['customer_id' => $other->id, 'product_id' => $productId]);
});

it('retains a saved entry as unavailable without exposing its title', function (string $change): void {
    [$productId, $publicId] = wishlistProduct($this->vendorId, $this->categoryId);
    $this->wishlist->add($this->customer->id, $publicId);
    expect($this->wishlist->page($this->customer->id)['items'])->toBe([
        ['public_id' => $publicId, 'title' => 'Notebook', 'available' => true],
    ]);

    match ($change) {
        'inactive product' => DB::table('products')->where('id', $productId)->update(['status' => 'inactive']),
        'blocked product' => DB::table('products')->where('id', $productId)->update(['blocked_at' => now(), 'blocked_reason' => 'Test hold']),
        'inactive variant' => DB::table('variants')->where('product_id', $productId)->update(['is_active' => false]),
        'suspended vendor' => DB::table('vendors')->where('id', $this->vendorId)->update(['status' => 'suspended']),
    };

    expect($this->wishlist->page($this->customer->id)['items'])->toBe([
        ['public_id' => $publicId, 'title' => null, 'available' => false],
    ]);
    $this->assertDatabaseHas('wishlist_items', ['customer_id' => $this->customer->id, 'product_id' => $productId]);
    $this->wishlist->remove($this->customer->id, $publicId);
    $this->assertDatabaseCount('wishlist_items', 0);
})->with(['inactive product', 'blocked product', 'inactive variant', 'suspended vendor']);

it('rejects new saves for missing or unavailable products and rejects staff and unknown customers', function (): void {
    [$productId, $publicId] = wishlistProduct($this->vendorId, $this->categoryId);
    DB::table('products')->where('id', $productId)->update(['status' => 'draft']);
    $staff = User::factory()->create(['platform_role' => 'admin']);

    expect($this->wishlist->add($this->customer->id, $publicId))->toBeFalse()
        ->and($this->wishlist->add($this->customer->id, (string) Str::ulid()))->toBeFalse();
    expect(fn () => $this->wishlist->add($staff->id, $publicId))->toThrow(DomainException::class)
        ->and(fn () => $this->wishlist->remove($staff->id, $publicId))->toThrow(DomainException::class)
        ->and(fn () => $this->wishlist->page($staff->id))->toThrow(DomainException::class)
        ->and(fn () => $this->wishlist->page(0))->toThrow(UserNotFound::class);
    $this->assertDatabaseCount('wishlist_items', 0);
});

it('enforces one wishlist item per customer and product through raw writes', function (): void {
    [$productId] = wishlistProduct($this->vendorId, $this->categoryId);
    $item = ['customer_id' => $this->customer->id, 'product_id' => $productId];
    DB::table('wishlist_items')->insert($item);

    expect(fn () => DB::table('wishlist_items')->insert($item))->toThrow(UniqueConstraintViolationException::class);
});

it('returns the next page without repeating items and keeps it through removals', function (): void {
    $publicIds = [];
    for ($index = 0; $index < 27; $index++) {
        [$id, $publicId] = wishlistProduct($this->vendorId, $this->categoryId);
        DB::table('wishlist_items')->insert(['customer_id' => $this->customer->id, 'product_id' => $id]);
        $publicIds[] = $publicId;
    }

    $first = $this->wishlist->page($this->customer->id);
    expect($first['items'])->toHaveCount(25)
        ->and($first['next_before_id'])->not->toBeNull();
    $next = $this->wishlist->page($this->customer->id, $first['next_before_id']);
    expect(array_column($next['items'], 'public_id'))->toBe([$publicIds[1], $publicIds[0]])
        ->and($next['next_before_id'])->toBeNull();

    $response = $this->actingAs($this->customer)->get('/ms/wishlist')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('languageLinks', null));
    $nextHref = $response->viewData('page')['props']['nextHref'];
    parse_str(parse_url($nextHref, PHP_URL_QUERY), $query);
    expect($query['before'])->not->toBe((string) $first['next_before_id']);
    $arabicHref = route('ar.storefront.wishlist.index', ['before' => $query['before']], absolute: false);
    $page = $this->get($nextHref.'&ignored=value')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items', 2)
            ->where('items.0.publicId', $publicIds[1])
            ->where('languageLinks.ar', $arabicHref)
            ->where('alternates.ar', url('/ar/wishlist')));
    $removeHref = $page->viewData('page')['props']['items'][0]['removeHref'];
    $this->get($arabicHref)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('locale', 'ar')
        ->has('items', 2)
        ->where('items.0.publicId', $publicIds[1])
        ->where('items.1.publicId', $publicIds[0])
        ->where('languageLinks.ms', route('ms.storefront.wishlist.index', ['before' => $query['before']], absolute: false)));

    $other = User::factory()->create();
    $this->wishlist->add($other->id, $publicIds[1]);
    $this->actingAs($other)->get($arabicHref)->assertNotFound();
    $this->delete($removeHref)->assertNotFound();
    expect($this->wishlist->page($other->id)['items'][0]['public_id'])->toBe($publicIds[1]);

    $this->actingAs($this->customer)->delete($removeHref)->assertStatus(303)->assertRedirect($nextHref);
    $remaining = $this->get($nextHref)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('items', 1)
        ->where('items.0.publicId', $publicIds[0])
        ->where('status', 'removed'));
    $this->delete($remaining->viewData('page')['props']['items'][0]['removeHref'])->assertRedirect($nextHref);
    $this->get($nextHref)->assertRedirect('/ms/wishlist');
    $this->get('/ms/wishlist')->assertInertia(fn (Assert $page) => $page
        ->has('items', 25)
        ->where('firstHref', null)
        ->where('status', 'removed'));
});

it('serves a localized wishlist and only saves to the signed-in customer', function (string $prefix, string $locale): void {
    [$productId, $publicId] = wishlistProduct($this->vendorId, $this->categoryId);
    $other = User::factory()->create();
    $this->actingAs($this->customer)->post($prefix.'/wishlist/'.$publicId, ['customer_id' => $other->id])
        ->assertStatus(303)->assertRedirect($prefix.'/wishlist');
    $this->assertDatabaseHas('wishlist_items', ['customer_id' => $this->customer->id, 'product_id' => $productId]);
    $this->assertDatabaseMissing('wishlist_items', ['customer_id' => $other->id]);

    $this->get($prefix.'/wishlist')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Storefront/Wishlist')
            ->has('items', 1)
            ->where('items.0.title', 'Notebook')
            ->where('items.0.href', route($locale.'.storefront.product', ['publicId' => $publicId]))
            ->where('items.0.removeHref', route($locale.'.storefront.wishlist.destroy', ['publicId' => $publicId]))
            ->where('status', 'saved'));

    $this->actingAs($other)->get($prefix.'/wishlist')
        ->assertInertia(fn (Assert $page) => $page->has('items', 0));
    $this->delete($prefix.'/wishlist/'.$publicId)->assertRedirect($prefix.'/wishlist');
    $this->assertDatabaseHas('wishlist_items', ['customer_id' => $this->customer->id, 'product_id' => $productId]);
})->with([['', 'en'], ['/ms', 'ms'], ['/ar', 'ar']]);

it('shows saved state only on the owning customer’s product page and clears it after removal', function (): void {
    [$productId, $publicId] = wishlistProduct($this->vendorId, $this->categoryId);
    $pageUrl = route('ms.storefront.product', ['publicId' => $publicId]);
    $this->wishlist->add($this->customer->id, $publicId);

    $this->get($pageUrl)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('wishlistSaved', false));
    $this->actingAs(User::factory()->create())->get($pageUrl)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('wishlistSaved', false));

    $this->actingAs($this->customer)->get($pageUrl)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('wishlistSaved', true));
    $this->delete('/ms/wishlist/'.$publicId)->assertStatus(303)->assertRedirect('/ms/wishlist');
    $this->assertDatabaseMissing('wishlist_items', ['customer_id' => $this->customer->id, 'product_id' => $productId]);
    $this->get($pageUrl)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('wishlistSaved', false));
});

it('rejects guests and both staff sessions on wishlist routes', function (): void {
    [, $publicId] = wishlistProduct($this->vendorId, $this->categoryId);
    $this->get('/ar/wishlist')->assertRedirect('/ar/login?account=wishlist');
    $this->post('/ms/wishlist/'.$publicId)->assertRedirect('/ms/login');
    $this->delete('/ar/wishlist/'.$publicId)->assertRedirect('/ar/login');

    $staff = User::factory()->create(['platform_role' => 'admin']);
    $this->actingAs($staff)->get('/wishlist')->assertForbidden();
    $this->post('/wishlist/'.$publicId)->assertForbidden();
    $this->delete('/wishlist/'.$publicId)->assertForbidden();
    $this->actingAs(StaffUser::findOrFail($staff->id), 'staff')->get('/wishlist')->assertForbidden();
    $this->assertDatabaseCount('wishlist_items', 0);
});

it('lets customers remove unavailable entries but rejects new saves and invalid cursors', function (): void {
    [$productId, $publicId] = wishlistProduct($this->vendorId, $this->categoryId);
    $this->actingAs($this->customer)->post('/ar/wishlist/'.$publicId)->assertRedirect('/ar/wishlist');
    DB::table('vendors')->where('id', $this->vendorId)->update(['status' => 'suspended']);

    $this->get('/ar/wishlist')->assertInertia(fn (Assert $page) => $page
        ->where('items.0.title', null)
        ->where('items.0.href', null));
    $this->post('/ar/wishlist/'.$publicId)->assertNotFound();
    $this->get('/wishlist?before=0')->assertNotFound();
    $this->get('/wishlist?before=invalid')->assertNotFound();
    $this->delete('/ar/wishlist/'.$publicId)->assertStatus(303)->assertRedirect('/ar/wishlist')
        ->assertSessionHas('wishlistStatus', 'removed');
    $this->assertDatabaseMissing('wishlist_items', ['product_id' => $productId]);
});
