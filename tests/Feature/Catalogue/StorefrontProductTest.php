<?php

declare(strict_types=1);

use App\Modules\Catalogue\Application\Queries\FindStorefrontProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('returns public product fields and only its active variants in price order', function (): void {
    $vendorId = DB::table('vendors')->insertGetId(['slug' => 'books', 'name' => 'Books', 'status' => 'approved']);
    $categoryId = DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'slug' => 'books',
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
        'is_active' => true,
    ]);
    $publicId = (string) Str::ulid();
    $product = [
        'vendor_id' => $vendorId,
        'category_id' => $categoryId,
        'title' => 'Notebook',
        'description' => 'Lined notebook',
        'brand' => 'Example Stationery',
        'status' => 'active',
    ];
    $productId = DB::table('products')->insertGetId($product + ['public_id' => $publicId, 'slug' => 'notebook']);
    $otherProductId = DB::table('products')->insertGetId($product + [
        'public_id' => (string) Str::ulid(), 'slug' => 'other-notebook',
    ]);
    $higher = (string) Str::ulid();
    $lower = (string) Str::ulid();
    foreach ([
        [$higher, $productId, 1500, 2000, true],
        [$lower, $productId, 1200, null, true],
        [(string) Str::ulid(), $productId, 999, null, false],
        [(string) Str::ulid(), $otherProductId, 100, null, true],
    ] as [$variantId, $ownerProductId, $price, $compareAt, $active]) {
        DB::table('variants')->insert([
            'public_id' => $variantId,
            'product_id' => $ownerProductId,
            'vendor_id' => $vendorId,
            'sku' => $variantId,
            'price_minor' => $price,
            'compare_at_minor' => $compareAt,
            'weight_grams' => 100,
            'is_active' => $active,
            'option_signature' => $variantId,
        ]);
    }

    $query = app(FindStorefrontProduct::class);
    expect($query->byPublicId($publicId))->toBe([
        'public_id' => $publicId,
        'title' => 'Notebook',
        'description' => 'Lined notebook',
        'brand' => 'Example Stationery',
        'categoryTrail' => [['slug' => 'books', 'name' => ['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku']]],
        'store' => ['name' => 'Books', 'slug' => 'books'],
        'variants' => [
            ['public_id' => $lower, 'price_minor' => 1200, 'compare_at_minor' => null, 'currency' => 'MYR'],
            ['public_id' => $higher, 'price_minor' => 1500, 'compare_at_minor' => 2000, 'currency' => 'MYR'],
        ],
    ])->and($query->byPublicId((string) Str::ulid()))->toBeNull();

    DB::table('variants')->where('product_id', $productId)->update(['is_active' => false]);
    expect($query->byPublicId($publicId))->toBeNull();

    DB::table('variants')->where('public_id', $lower)->update(['is_active' => true]);
    DB::table('products')->where('id', $productId)->update(['blocked_at' => now()]);
    expect($query->byPublicId($publicId))->toBeNull();

    DB::table('products')->where('id', $productId)->update(['blocked_at' => null]);
    DB::table('vendors')->where('id', $vendorId)->update(['status' => 'suspended']);
    expect($query->byPublicId($publicId))->toBeNull();
});
