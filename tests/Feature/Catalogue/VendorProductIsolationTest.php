<?php

declare(strict_types=1);

use App\Modules\Catalogue\Application\Queries\VendorProducts;
use App\Modules\Identity\Domain\User;
use App\Modules\Identity\Filament\StaffUser;
use App\Modules\Vendors\Application\ResolveVendorContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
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
