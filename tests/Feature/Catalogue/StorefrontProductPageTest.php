<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function storefrontPageProduct(string $visibility = 'visible', bool $multiplePrices = false): string
{
    $vendor = DB::table('vendors')->insertGetId([
        'slug' => 'books', 'name' => 'Books', 'status' => $visibility === 'suspended' ? 'suspended' : 'approved',
    ]);
    $category = DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'slug' => 'books',
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
        'is_active' => true,
    ]);
    $publicId = (string) Str::ulid();
    $product = DB::table('products')->insertGetId([
        'public_id' => $publicId,
        'vendor_id' => $vendor,
        'category_id' => $category,
        'slug' => 'notebook',
        'title' => 'Notebook',
        'description' => 'Lined pages',
        'brand' => 'Example Stationery',
        'status' => $visibility === 'draft' ? 'draft' : 'active',
        'blocked_at' => $visibility === 'blocked' ? now() : null,
    ]);

    $variants = $multiplePrices ? [[1900, true], [1500, true], [900, false]] : [[1500, $visibility !== 'inactive']];
    foreach ($variants as $index => [$price, $active]) {
        DB::table('variants')->insert([
            'public_id' => (string) Str::ulid(),
            'product_id' => $product,
            'vendor_id' => $vendor,
            'sku' => 'NOTE-'.$index,
            'price_minor' => $price,
            'compare_at_minor' => 2500,
            'weight_grams' => 100,
            'is_active' => $active,
            'option_signature' => (string) $index,
        ]);
    }

    return $publicId;
}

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
