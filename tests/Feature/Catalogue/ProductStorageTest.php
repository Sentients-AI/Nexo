<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function productStorageVendor(string $slug): int
{
    return DB::table('vendors')->insertGetId(['slug' => $slug, 'name' => $slug]);
}

function productStorageCategory(): int
{
    return DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'slug' => 'books',
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
    ]);
}

function productStorageProduct(int $vendor, int $category, array $overrides = []): int
{
    return DB::table('products')->insertGetId($overrides + [
        'public_id' => (string) Str::ulid(),
        'vendor_id' => $vendor,
        'category_id' => $category,
        'slug' => 'notebook',
        'title' => 'Notebook',
        'description' => 'A lined notebook',
    ]);
}

function productStorageVariant(int $product, int $vendor, array $overrides = []): int
{
    return DB::table('variants')->insertGetId($overrides + [
        'public_id' => (string) Str::ulid(),
        'product_id' => $product,
        'vendor_id' => $vendor,
        'sku' => 'NOTE-A5',
        'price_minor' => 1500,
        'weight_grams' => 250,
    ]);
}

it('allows the same product slug and SKU across vendors and defaults new variants to inactive', function () {
    $category = productStorageCategory();
    $one = productStorageVendor('one');
    $two = productStorageVendor('two');

    $first = productStorageProduct($one, $category);
    $second = productStorageProduct($two, $category);
    $variant = productStorageVariant($first, $one);
    productStorageVariant($second, $two);

    $record = DB::table('variants')->where('id', $variant)->sole();
    expect(DB::table('products')->where('id', $first)->value('status'))->toBe('draft')
        ->and($record->is_active)->toBe(0)
        ->and($record->currency)->toBe('MYR')
        ->and($record->price_minor)->toBe(1500);
});

it('rejects variant ownership mismatches on inserts and updates', function () {
    $one = productStorageVendor('one');
    $two = productStorageVendor('two');
    $product = productStorageProduct($one, productStorageCategory());

    expect(fn () => productStorageVariant($product, $two))->toThrow(QueryException::class, '1452');
    $variant = productStorageVariant($product, $one);

    expect(fn () => DB::table('variants')->where('id', $variant)->update(['vendor_id' => $two]))
        ->toThrow(QueryException::class, '1452');
    expect(fn () => DB::table('products')->where('id', $product)->update(['vendor_id' => $two]))
        ->toThrow(QueryException::class, '1451');
});

it('preserves vendor, category and product references while dependent rows exist', function () {
    $vendor = productStorageVendor('one');
    $category = productStorageCategory();
    expect(fn () => productStorageProduct($vendor, 0))->toThrow(QueryException::class, '1452');
    expect(fn () => productStorageProduct(0, $category))->toThrow(QueryException::class, '1452');

    $product = productStorageProduct($vendor, $category);
    productStorageVariant($product, $vendor);
    foreach (['vendors' => $vendor, 'categories' => $category, 'products' => $product] as $table => $id) {
        expect(fn () => DB::table($table)->where('id', $id)->delete())->toThrow(QueryException::class, '1451');
    }
});

it('rejects duplicate slugs and SKUs within a vendor and duplicate option combinations within a product', function () {
    $vendor = productStorageVendor('one');
    $category = productStorageCategory();
    $first = productStorageProduct($vendor, $category);
    $second = productStorageProduct($vendor, $category, ['slug' => 'journal']);
    productStorageVariant($first, $vendor);

    expect(fn () => productStorageProduct($vendor, $category))->toThrow(QueryException::class, 'products_vendor_id_slug_unique');
    expect(fn () => productStorageVariant($second, $vendor))->toThrow(QueryException::class, 'variants_vendor_id_sku_unique');
    expect(fn () => productStorageVariant($first, $vendor, ['sku' => 'NOTE-OTHER']))
        ->toThrow(QueryException::class, 'variants_product_id_option_signature_unique');
});

it('checks supported product states and basic identity fields', function (array $fields, string $constraint) {
    expect(fn () => productStorageProduct(productStorageVendor('one'), productStorageCategory(), $fields))
        ->toThrow(QueryException::class, $constraint);
})->with([
    [['status' => 'ACTIVE'], 'products_status_check'],
    [['public_id' => '90000000000000000000000000'], 'products_public_id_check'],
    [['slug' => ' '], 'products_slug_check'],
    [['title' => ' '], 'products_title_check'],
]);

it('checks variant price, currency, SKU and active flag', function (array $fields, string $constraint) {
    $vendor = productStorageVendor('one');
    $product = productStorageProduct($vendor, productStorageCategory());

    expect(fn () => productStorageVariant($product, $vendor, $fields))->toThrow(QueryException::class, $constraint);
})->with([
    [['price_minor' => 0], 'variants_price_check'],
    [['compare_at_minor' => 1500], 'variants_compare_at_check'],
    [['currency' => 'myr'], 'variants_currency_check'],
    [['currency' => 'USD'], 'variants_currency_check'],
    [['sku' => ' '], 'variants_sku_check'],
    [['public_id' => '90000000000000000000000000'], 'variants_public_id_check'],
    [['is_active' => 2], 'variants_active_check'],
]);
