<?php

declare(strict_types=1);

use App\Modules\Catalogue\Application\Queries\CheckProductSellability;
use App\Modules\Vendors\Contracts\VendorApproval;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function sellabilityProduct(int $vendorId, int $categoryId, string $status, bool $blocked): array
{
    $publicId = (string) Str::ulid();

    return [
        DB::table('products')->insertGetId([
            'public_id' => $publicId,
            'vendor_id' => $vendorId,
            'category_id' => $categoryId,
            'slug' => $publicId,
            'title' => 'Notebook',
            'description' => 'Lined notebook',
            'status' => $status,
            'blocked_at' => $blocked ? now() : null,
            'blocked_reason' => $blocked ? 'Moderation hold' : null,
        ]),
        $publicId,
    ];
}

function sellabilityVariant(int $productId, int $vendorId, bool $active): void
{
    $publicId = (string) Str::ulid();
    DB::table('variants')->insert([
        'public_id' => $publicId,
        'product_id' => $productId,
        'vendor_id' => $vendorId,
        'sku' => $publicId,
        'price_minor' => 1000,
        'weight_grams' => 100,
        'is_active' => $active,
    ]);
}

beforeEach(function (): void {
    $this->categoryId = DB::table('categories')->insertGetId([
        'public_id' => (string) Str::ulid(),
        'slug' => 'books',
        'name' => json_encode(['en' => 'Books', 'ar' => 'كتب', 'ms' => 'Buku'], JSON_THROW_ON_ERROR),
        'is_active' => true,
    ]);
});

it('requires all four sellability conditions', function (
    string $status,
    bool $blocked,
    string $vendorStatus,
    bool $activeVariant,
): void {
    $vendorId = DB::table('vendors')->insertGetId(['name' => 'Books', 'slug' => 'books', 'status' => $vendorStatus]);
    [$productId, $publicId] = sellabilityProduct($vendorId, $this->categoryId, $status, $blocked);
    sellabilityVariant($productId, $vendorId, $activeVariant);

    expect(app(CheckProductSellability::class)->byPublicId($publicId))
        ->toBe($status === 'active' && ! $blocked && $vendorStatus === 'approved' && $activeVariant);
})->with(['draft', 'active', 'inactive'])
    ->with([false, true])
    ->with(['pending', 'approved', 'suspended'])
    ->with([false, true]);

it('requires an active variant of the selected product and rejects unknown identifiers', function (): void {
    $vendorId = DB::table('vendors')->insertGetId(['name' => 'Books', 'slug' => 'books', 'status' => 'approved']);
    [$first, $publicId] = sellabilityProduct($vendorId, $this->categoryId, 'active', false);
    [$second] = sellabilityProduct($vendorId, $this->categoryId, 'active', false);
    sellabilityVariant($second, $vendorId, true);

    $query = app(CheckProductSellability::class);
    expect($query->byPublicId($publicId))->toBeFalse()
        ->and($query->byPublicId((string) Str::ulid()))->toBeFalse()
        ->and(app(VendorApproval::class)->isApproved(0))->toBeFalse();

    sellabilityVariant($first, $vendorId, true);
    expect($query->byPublicId($publicId))->toBeTrue();

    DB::table('vendors')->where('id', $vendorId)->update(['status' => 'suspended']);
    expect($query->byPublicId($publicId))->toBeFalse();
});
