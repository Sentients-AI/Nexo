<?php

declare(strict_types=1);

use App\Modules\Catalogue\Application\Queries\ListStorefrontCategoryProducts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function browseCategory(string $slug, ?object $parent = null, bool $active = true): object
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

function browseVendor(string $slug, string $status = 'approved'): int
{
    return DB::table('vendors')->insertGetId(['name' => $slug, 'slug' => $slug, 'status' => $status]);
}

/** @param list<array{int, bool}> $variants */
function browseProduct(object $category, int $vendor, string $slug, array $variants = [[2000, true]], array $overrides = []): string
{
    $publicId = (string) Str::ulid();
    $id = DB::table('products')->insertGetId($overrides + [
        'public_id' => $publicId,
        'category_id' => $category->id,
        'vendor_id' => $vendor,
        'slug' => $slug,
        'title' => $slug,
        'description' => 'Description',
        'status' => 'active',
    ]);

    foreach ($variants as $position => [$price, $active]) {
        DB::table('variants')->insert([
            'public_id' => (string) Str::ulid(),
            'product_id' => $id,
            'vendor_id' => $vendor,
            'sku' => $publicId.'-'.$position,
            'option_signature' => (string) $position,
            'price_minor' => $price,
            'weight_grams' => 100,
            'is_active' => $active,
        ]);
    }

    return $publicId;
}

it('lists only sellable products in the visible category subtree with the lowest active price', function (): void {
    $root = browseCategory('books');
    $child = browseCategory('fiction', $root);
    $hidden = browseCategory('hidden', $root, active: false);
    $hiddenLeaf = browseCategory('hidden-leaf', $hidden);
    $other = browseCategory('office');

    $approved = browseVendor('approved');
    $suspended = browseVendor('suspended', 'suspended');
    $pending = browseVendor('pending', 'pending');

    $publicId = browseProduct($child, $approved, 'visible', [[2000, true], [1500, true], [1000, false]]);
    browseProduct($child, $approved, 'blocked', overrides: ['blocked_at' => now()]);
    browseProduct($child, $approved, 'draft', overrides: ['status' => 'draft']);
    browseProduct($child, $approved, 'inactive-variant', [[1000, false]]);
    browseProduct($child, $approved, 'no-variant', []);
    browseProduct($child, $suspended, 'suspended-listing');
    browseProduct($child, $pending, 'pending-listing');
    browseProduct($hiddenLeaf, $approved, 'hidden-listing');
    browseProduct($other, $approved, 'other-listing');

    $query = app(ListStorefrontCategoryProducts::class);
    expect($query->byCategorySlug('books'))->toBe([
        'items' => [['public_id' => $publicId, 'title' => 'visible', 'price_minor' => 1500, 'currency' => 'MYR']],
        'next_cursor' => null,
    ])->and($query->byCategorySlug('hidden-leaf'))->toBeNull()
        ->and($query->byCategorySlug('missing'))->toBeNull();
});

it('pages across approved vendors with a stable cursor and stops at the last visible result', function (): void {
    $root = browseCategory('books');
    $leaf = browseCategory('fiction', $root);
    $firstVendor = browseVendor('first');
    $secondVendor = browseVendor('second');

    $ids = [browseProduct($leaf, $firstVendor, 'first-book'), browseProduct($leaf, $secondVendor, 'second-book')];
    sort($ids, SORT_STRING);

    $query = app(ListStorefrontCategoryProducts::class);
    $page = $query->byCategorySlug('fiction', limit: 1);
    expect(array_column($page['items'], 'public_id'))->toBe([$ids[0]])
        ->and($page['next_cursor'])->toBe($ids[0]);

    $next = $query->byCategorySlug('fiction', after: $page['next_cursor'], limit: 1);
    expect(array_column($next['items'], 'public_id'))->toBe([$ids[1]])
        ->and($next['next_cursor'])->toBeNull()
        ->and($query->byCategorySlug('fiction', after: $ids[1]))->toBe(['items' => [], 'next_cursor' => null]);

    DB::table('categories')->where('id', $root->id)->update(['is_active' => false]);
    expect($query->byCategorySlug('fiction'))->toBeNull();
});
