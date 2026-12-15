<?php

declare(strict_types=1);

use App\Modules\Engagement\Application\CustomerStoreFollows;
use App\Modules\Identity\Contracts\UserNotFound;
use App\Modules\Identity\Domain\User;
use App\Modules\Identity\Filament\StaffUser;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->customer = User::factory()->create();
    $this->follows = app(CustomerStoreFollows::class);
    $this->vendorId = DB::table('vendors')->insertGetId(['name' => 'Books', 'slug' => 'books', 'status' => 'approved']);
});

it('follows and unfollows an approved store idempotently for one customer', function (): void {
    $other = User::factory()->create();

    expect($this->follows->follow($this->customer->id, $this->vendorId))->toBeTrue()
        ->and($this->follows->follow($this->customer->id, $this->vendorId))->toBeTrue()
        ->and($this->follows->approvedVendorIds($this->customer->id))->toBe([$this->vendorId])
        ->and($this->follows->approvedVendorIds($other->id))->toBe([]);
    $this->assertDatabaseCount('store_follows', 1);

    $this->follows->follow($other->id, $this->vendorId);
    $this->follows->unfollow($other->id, $this->vendorId);
    $this->follows->unfollow($other->id, $this->vendorId);
    $this->assertDatabaseHas('store_follows', ['customer_id' => $this->customer->id, 'vendor_id' => $this->vendorId]);
    $this->assertDatabaseMissing('store_follows', ['customer_id' => $other->id]);
});

it('suppresses suspended stores from the feed without deleting follows', function (): void {
    $this->follows->follow($this->customer->id, $this->vendorId);

    DB::table('vendors')->where('id', $this->vendorId)->update(['status' => 'suspended']);
    expect($this->follows->approvedVendorIds($this->customer->id))->toBe([]);
    $this->assertDatabaseHas('store_follows', ['customer_id' => $this->customer->id, 'vendor_id' => $this->vendorId]);

    DB::table('vendors')->where('id', $this->vendorId)->update(['status' => 'approved']);
    expect($this->follows->approvedVendorIds($this->customer->id))->toBe([$this->vendorId]);

    DB::table('vendors')->where('id', $this->vendorId)->update(['status' => 'suspended']);
    $this->follows->unfollow($this->customer->id, $this->vendorId);
    $this->assertDatabaseCount('store_follows', 0);
});

it('rejects new follows for unapproved or missing stores and requires a customer', function (): void {
    $pending = DB::table('vendors')->insertGetId(['name' => 'Art', 'slug' => 'art', 'status' => 'pending']);
    $staff = User::factory()->create(['platform_role' => 'admin']);

    expect($this->follows->follow($this->customer->id, $pending))->toBeFalse()
        ->and($this->follows->follow($this->customer->id, 0))->toBeFalse()
        ->and(fn () => $this->follows->follow($staff->id, $this->vendorId))->toThrow(DomainException::class)
        ->and(fn () => $this->follows->unfollow($staff->id, $this->vendorId))->toThrow(DomainException::class)
        ->and(fn () => $this->follows->approvedVendorIds($staff->id))->toThrow(DomainException::class)
        ->and(fn () => $this->follows->approvedVendorIds(0))->toThrow(UserNotFound::class);
    $this->assertDatabaseCount('store_follows', 0);
});

it('enforces a unique customer and vendor pair through raw writes', function (): void {
    $row = ['customer_id' => $this->customer->id, 'vendor_id' => $this->vendorId];
    DB::table('store_follows')->insert($row);

    expect(fn () => DB::table('store_follows')->insert($row))->toThrow(UniqueConstraintViolationException::class);
});

function followedFeedProduct(int $vendorId, int $categoryId, string $slug, string $published, bool $blocked = false): string
{
    $publicId = (string) Str::ulid();
    $productId = DB::table('products')->insertGetId([
        'public_id' => $publicId,
        'vendor_id' => $vendorId,
        'category_id' => $categoryId,
        'slug' => $slug,
        'title' => $slug,
        'description' => 'Product description',
        'status' => 'active',
        'published_at' => $published,
        'blocked_at' => $blocked ? now() : null,
    ]);
    DB::table('variants')->insert([
        'public_id' => (string) Str::ulid(),
        'product_id' => $productId,
        'vendor_id' => $vendorId,
        'sku' => $publicId,
        'price_minor' => 1500,
        'weight_grams' => 100,
        'is_active' => true,
    ]);

    return $publicId;
}

it('follows a store from a customer session and shows recent sellable products in localized links', function (): void {
    $otherVendor = DB::table('vendors')->insertGetId(['name' => 'Other', 'slug' => 'other', 'status' => 'approved']);
    $category = DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'slug' => 'books',
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
        'is_active' => true,
    ]);

    $newest = followedFeedProduct($this->vendorId, $category, 'newest', '2026-12-01 00:00:00');
    $older = followedFeedProduct($this->vendorId, $category, 'older', '2026-11-01 00:00:00');
    followedFeedProduct($otherVendor, $category, 'other', '2026-12-02 00:00:00');
    followedFeedProduct($this->vendorId, $category, 'blocked', '2026-12-02 00:00:00', blocked: true);

    $this->actingAs($this->customer)->post('/ms/following/stores/books')->assertStatus(303)->assertRedirect('/ms/following');
    $this->get('/ms/following')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/FollowedStores')
        ->has('stores', 1)
        ->where('stores.0.name', 'Books')
        ->where('stores.0.href', url('/ms/stores/books'))
        ->missing('stores.0.vendor_id')
        ->where('status', 'followed')
        ->where('products', [
            ['title' => 'newest', 'price' => ['amount' => 1500, 'currency' => 'MYR'], 'href' => url('/ms/products/'.$newest)],
            ['title' => 'older', 'price' => ['amount' => 1500, 'currency' => 'MYR'], 'href' => url('/ms/products/'.$older)],
        ]));
});

it('hides a suspended store and allows only its follower to remove it through the storefront', function (): void {
    $other = User::factory()->create();
    $this->follows->follow($this->customer->id, $this->vendorId);
    DB::table('vendors')->where('id', $this->vendorId)->update(['status' => 'suspended']);

    $page = $this->actingAs($this->customer)->get('/ar/following')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('stores', 1)
            ->where('stores.0.name', null)
            ->where('stores.0.href', null)
            ->has('products', 0));
    $token = $page->viewData('page')['props']['stores'][0]['token'];

    $this->actingAs($other)->get('/ar/following')->assertInertia(fn (Assert $page) => $page->has('stores', 0));
    $this->delete('/ar/following/stores', ['follow' => $token])->assertNotFound();
    $this->assertDatabaseCount('store_follows', 1);

    $this->actingAs($this->customer)->delete('/ar/following/stores', ['follow' => $token])
        ->assertStatus(303)->assertRedirect('/ar/following')->assertSessionHas('followStatus', 'unfollowed');
    $this->assertDatabaseCount('store_follows', 0);
});

it('rejects guest mutations, staff accounts and follows of unavailable stores', function (): void {
    $this->get('/ar/following')->assertRedirect('/ar/login?account=following');
    $this->post('/ms/following/stores/books')->assertRedirect('/ms/login');
    $this->delete('/following/stores')->assertRedirect('/login');

    $this->actingAs($this->customer)->post('/following/stores/missing')->assertNotFound();
    $staff = User::factory()->create(['platform_role' => 'admin']);
    $this->actingAs($staff)->post('/following/stores/books')->assertForbidden();
    $this->get('/following')->assertForbidden();
    $this->actingAs(StaffUser::findOrFail($staff->id), 'staff')->get('/following')->assertForbidden();
    $this->assertDatabaseCount('store_follows', 0);
});

it('shows the active store follow only to its customer and removes it from the store page', function (): void {
    $other = User::factory()->create();
    $staff = User::factory()->create(['platform_role' => 'admin']);
    $this->get('/ms/stores/books')->assertInertia(fn (Assert $page) => $page->where('storeFollowToken', null));
    $this->follows->follow($this->customer->id, $this->vendorId);

    $response = $this->actingAs($this->customer)->get('/ms/stores/books')->assertOk();
    $token = $response->viewData('page')['props']['storeFollowToken'];
    expect($token)->toBeString()->not->toBeEmpty();
    $this->get('/ms')->assertInertia(fn (Assert $page) => $page->where('storeFollowToken', null));

    $this->actingAs($other)->get('/ms/stores/books')->assertInertia(fn (Assert $page) => $page->where('storeFollowToken', null));
    $this->delete('/ms/following/stores', ['follow' => $token])->assertNotFound();
    $this->actingAs($staff)->get('/ms/stores/books')->assertInertia(fn (Assert $page) => $page->where('storeFollowToken', null));

    $this->actingAs($this->customer)->delete('/ms/following/stores', ['follow' => $token])
        ->assertStatus(303)->assertRedirect('/ms/following');
    $this->get('/ms/stores/books')->assertInertia(fn (Assert $page) => $page->where('storeFollowToken', null));
    $this->assertDatabaseCount('store_follows', 0);
});
