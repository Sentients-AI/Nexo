<?php

declare(strict_types=1);
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
