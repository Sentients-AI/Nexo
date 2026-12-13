<?php

declare(strict_types=1);

use App\Modules\Catalogue\Application\Queries\ListStorefrontCategories;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function storefrontCategory(string $slug, ?object $parent = null, int $position = 0, bool $active = true): object
{
    $id = DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'slug' => $slug,
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
        'parent_id' => $parent?->id,
        'parent_path' => $parent?->path,
        'position' => $position,
        'is_active' => $active,
    ]);

    return DB::table('categories')->where('id', $id)->sole();
}

it('returns public category references, translations and deterministic sibling ordering', function (): void {
    $root = storefrontCategory('books', position: 5);
    storefrontCategory('art', position: 5);
    storefrontCategory('supplies');
    $fiction = storefrontCategory('fiction', $root, position: 2);
    storefrontCategory('guides', $root);
    storefrontCategory('mysteries', $fiction);

    $categories = app(ListStorefrontCategories::class)->handle();

    expect(array_column($categories, 'slug'))->toBe(['supplies', 'art', 'books', 'guides', 'fiction', 'mysteries'])
        ->and($categories[2])->toBe([
            'public_id' => $root->public_id,
            'slug' => 'books',
            'parent_slug' => null,
            'name' => ['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'],
        ])
        ->and($categories[4]['parent_slug'])->toBe('books')
        ->and($categories[5]['parent_slug'])->toBe('fiction');
});

it('hides an inactive subtree even when its descendants are active', function (): void {
    $root = storefrontCategory('books');
    $hiddenBranch = storefrontCategory('fiction', $root, active: false);
    storefrontCategory('mysteries', $hiddenBranch);
    $visible = storefrontCategory('guides', $root);
    storefrontCategory('travel', $visible);

    $query = app(ListStorefrontCategories::class);
    expect(array_column($query->handle(), 'slug'))->toBe(['books', 'guides', 'travel']);

    DB::table('categories')->where('id', $root->id)->update(['is_active' => false]);
    expect($query->handle())->toBe([]);
});

it('links the first six active root categories from each localized homepage', function (string $locale, string $prefix, string $name): void {
    $books = storefrontCategory('books', position: 5);
    storefrontCategory('hidden', active: false);
    storefrontCategory('child', $books);
    storefrontCategory('music', position: 5);
    storefrontCategory('art', position: 5);
    storefrontCategory('outdoors', position: 10);
    storefrontCategory('homewares', position: 9);
    storefrontCategory('supplies', position: 1);
    storefrontCategory('toys', position: 20);

    $expected = array_map(static fn (string $slug): array => [
        'name' => $name,
        'href' => route($locale.'.storefront.category', ['slug' => $slug]),
    ], ['supplies', 'art', 'books', 'music', 'homewares', 'outdoors']);

    $this->get($prefix.'/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/Home')
        ->where('categories', $expected));
})->with([
    ['en', '', 'Books'],
    ['ms', '/ms', 'Buku'],
    ['ar', '/ar', 'كتب'],
]);

it('keeps the homepage available with an empty catalogue', function (): void {
    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/Home')
        ->has('categories', 0));
});
