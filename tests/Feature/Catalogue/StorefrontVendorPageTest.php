<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function vendorPageItem(int $vendorId, int $categoryId, string $slug, bool $blocked = false): string
{
    $publicId = (string) Str::ulid();
    $productId = DB::table('products')->insertGetId([
        'public_id' => $publicId,
        'vendor_id' => $vendorId,
        'category_id' => $categoryId,
        'slug' => $slug,
        'title' => $slug,
        'description' => 'Description',
        'status' => 'active',
        'blocked_at' => $blocked ? now() : null,
    ]);
    DB::table('variants')->insert([
        'public_id' => (string) Str::ulid(),
        'product_id' => $productId,
        'vendor_id' => $vendorId,
        'sku' => $slug,
        'price_minor' => 1500,
        'weight_grams' => 100,
        'is_active' => true,
    ]);

    return $publicId;
}

it('lets guests follow a localized product link to a vendor store that exposes only matching sellable products', function (string $prefix): void {
    $vendor = DB::table('vendors')->insertGetId(['name' => 'Book Shop', 'slug' => 'books', 'status' => 'approved']);
    $other = DB::table('vendors')->insertGetId(['name' => 'Other Shop', 'slug' => 'other', 'status' => 'approved']);
    $category = DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'slug' => 'books',
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
        'is_active' => true,
    ]);

    $id = vendorPageItem($vendor, $category, 'notebook');
    vendorPageItem($vendor, $category, 'blocked', blocked: true);
    vendorPageItem($other, $category, 'other-notebook');

    $this->get($prefix.'/products/'.$id)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('store', [
            'name' => 'Book Shop', 'href' => url($prefix.'/stores/books'),
        ]));

    $this->get($prefix.'/stores/books')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Storefront/VendorStore')
            ->where('name', 'Book Shop')
            ->where('products', [[
                'title' => 'notebook', 'price' => ['amount' => 1500, 'currency' => 'MYR'],
                'href' => url($prefix.'/products/'.$id),
            ]])->where('nextHref', null)->missing('vendor_id'));
})->with(['', '/ar', '/ms']);

it('retains the vendor product page when switching storefront languages', function (): void {
    $vendor = DB::table('vendors')->insertGetId(['name' => 'Books', 'slug' => 'books', 'status' => 'approved']);
    $category = DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'slug' => 'books',
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
        'is_active' => true,
    ]);
    $ids = [];
    foreach (range(1, 25) as $index) {
        $ids[] = vendorPageItem($vendor, $category, 'book-'.$index);
    }
    sort($ids, SORT_STRING);
    $next = '/stores/books?after='.$ids[23];

    $this->get('/stores/books')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('products', 24)->where('nextHref', url($next))->where('languageLinks', null));
    $this->get($next.'&ignored=value')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('products', 1)->where('products.0.href', url('/products/'.$ids[24]))
        ->where('languageLinks.ms', '/ms'.$next)
        ->where('alternates.ms', url('/ms/stores/books')));
    $this->get('/ms'.$next)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('products', 1)->where('products.0.href', url('/ms/products/'.$ids[24]))
        ->where('languageLinks.en', $next));
});

it('links at most six approved public stores from the localized homepage', function (): void {
    foreach (range(1, 7) as $index) {
        DB::table('vendors')->insert(['name' => 'Shop '.$index, 'slug' => 'shop-'.$index, 'status' => 'approved']);
    }
    foreach (['pending', 'suspended'] as $status) {
        DB::table('vendors')->insert(['name' => $status, 'slug' => $status, 'status' => $status]);
    }

    $stores = array_map(static fn (int $index): array => [
        'name' => 'Shop '.$index,
        'href' => url('/ar/stores/shop-'.$index),
    ], range(7, 2));

    $this->get('/ar')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/Home')->where('stores', $stores));
    $this->get($stores[0]['href'])->assertOk();
});

it('serves an empty approved store and rejects unapproved or missing stores and malformed cursors', function (): void {
    foreach (['approved', 'pending', 'suspended'] as $status) {
        DB::table('vendors')->insert(['name' => $status, 'slug' => $status, 'status' => $status]);
    }

    $this->get('/ar/stores/approved')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('products', [])->where('locale', 'ar'));

    foreach (['missing', 'pending', 'suspended', 'approved?after=invalid'] as $target) {
        $this->get('/ar/stores/'.$target)->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Errors/ErrorPage')->where('locale', 'ar'));
    }
});
