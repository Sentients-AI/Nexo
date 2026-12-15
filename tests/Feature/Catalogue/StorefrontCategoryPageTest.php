<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function categoryPageNode(string $slug, ?object $parent = null, bool $active = true): object
{
    $id = DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'slug' => $slug,
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
        'parent_id' => $parent?->id,
        'parent_path' => $parent?->path,
        'is_active' => $active,
    ]);

    return DB::table('categories')->where('id', $id)->sole();
}

function categoryPageListing(int $categoryId, int $vendorId, string $slug, bool $active = true): string
{
    $publicId = (string) Str::ulid();
    $id = DB::table('products')->insertGetId([
        'public_id' => $publicId,
        'category_id' => $categoryId,
        'vendor_id' => $vendorId,
        'slug' => $slug,
        'title' => $slug,
        'description' => 'Description',
        'status' => $active ? 'active' : 'draft',
    ]);
    DB::table('variants')->insert([
        'public_id' => (string) Str::ulid(),
        'product_id' => $id,
        'vendor_id' => $vendorId,
        'sku' => $slug,
        'price_minor' => 1500,
        'weight_grams' => 100,
        'is_active' => true,
    ]);

    return $publicId;
}

it('links localized root categories to sellable product pages for guests', function (string $prefix, string $name): void {
    $root = categoryPageNode('books');
    $child = categoryPageNode('fiction', $root);
    $leaf = categoryPageNode('mysteries', $child);
    categoryPageNode('hidden', active: false);
    $vendor = DB::table('vendors')->insertGetId(['slug' => 'books', 'name' => 'Books', 'status' => 'approved']);
    $id = categoryPageListing($leaf->id, $vendor, 'notebook');
    categoryPageListing($leaf->id, $vendor, 'draft', active: false);

    $this->get($prefix.'/categories')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Storefront/Categories')
            ->where('categories', [['name' => $name, 'href' => url($prefix.'/categories/books')]])
            ->missing('products'));

    $this->get($prefix.'/categories/books')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Storefront/Categories')
            ->where('title', $name)
            ->where('categories.0.href', url($prefix.'/categories/fiction'))
            ->where('products', [[
                'title' => 'notebook', 'price' => ['amount' => 1500, 'currency' => 'MYR'],
                'href' => url($prefix.'/products/'.$id),
            ]])
            ->where('nextHref', null));

    $this->get($prefix.'/categories/fiction')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('categoryTrail', 1)->where('categoryTrail.0.slug', 'books'));

    $this->get($prefix.'/products/'.$id)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Storefront/Product')
            ->has('categoryTrail', 3)->where('categoryTrail.0.slug', 'books')->where('categoryTrail.1.slug', 'fiction')->where('categoryTrail.2.slug', 'mysteries'));

    DB::table('categories')->where('id', $root->id)->update(['is_active' => false]);
    $this->get($prefix.'/products/'.$id)->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('categoryTrail', []));
})->with([['', 'Books'], ['/ms', 'Buku'], ['/ar', 'كتب']]);

it('offers the next and first page links with no duplicate listing', function (): void {
    $root = categoryPageNode('books');
    $vendor = DB::table('vendors')->insertGetId(['slug' => 'books', 'name' => 'Books', 'status' => 'approved']);
    $ids = [];
    foreach (range(1, 25) as $index) {
        $ids[] = categoryPageListing($root->id, $vendor, 'book-'.$index);
    }
    sort($ids, SORT_STRING);
    $next = '/categories/books?after='.$ids[23];

    $this->get('/categories/books')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('products', 24)->where('nextHref', url($next))->where('firstHref', null)->where('languageLinks', null));
    $this->get($next)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('products', 1)->where('products.0.href', url('/products/'.$ids[24]))
        ->where('nextHref', null)->where('firstHref', url('/categories/books'))
        ->where('alternates.ar', url('/ar/categories/books'))
        ->where('languageLinks.ar', '/ar'.$next));
    $this->get('/ar'.$next)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('products', 1)->where('products.0.href', url('/ar/products/'.$ids[24]))
        ->where('languageLinks.en', $next));
});

it('rejects hidden categories and malformed cursors with localized 404 responses', function (): void {
    $hidden = categoryPageNode('hidden', active: false);
    categoryPageNode('child', $hidden);
    categoryPageNode('books');

    foreach (['missing', 'child', 'books?after=invalid', 'books?after%5B%5D=invalid'] as $target) {
        $this->get('/ar/categories/'.$target)->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('Errors/ErrorPage')->where('locale', 'ar'));
    }
});
