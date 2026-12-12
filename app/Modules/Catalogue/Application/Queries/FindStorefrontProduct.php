<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Vendors\Contracts\VendorApproval;
use Illuminate\Support\Facades\DB;

/** @phpstan-import-type Trail from FindStorefrontCategoryTrail */
final readonly class FindStorefrontProduct
{
    public function __construct(
        private CheckProductSellability $sellability,
        private FindStorefrontCategoryTrail $categoryTrail,
        private VendorApproval $vendors,
    ) {}

    /**
     * @return array{
     *     public_id: string,
     *     title: string,
     *     description: string,
     *     brand: string|null,
     *     categoryTrail: Trail,
     *     store: array{name: string, slug: string},
     *     variants: list<array{public_id: string, price_minor: int, compare_at_minor: int|null, currency: string}>
     * }|null
     */
    public function byPublicId(string $publicId): ?array
    {
        // Keep the eligibility decision and the displayed data in the same
        // read snapshot, including when an existing transaction calls us.
        return DB::transaction(function () use ($publicId): ?array {
            if (! $this->sellability->byPublicId($publicId)) {
                return null;
            }

            $product = DB::table('products')->where('public_id', $publicId)
                ->sole(['id', 'public_id', 'title', 'description', 'brand', 'category_id', 'vendor_id']);
            $store = $this->vendors->approvedStoreById($product->vendor_id);
            if ($store === null) {
                return null;
            }

            $variants = DB::table('variants')->where('product_id', $product->id)
                ->where('is_active', true)
                ->orderBy('price_minor')->orderBy('public_id')
                ->get(['public_id', 'price_minor', 'compare_at_minor', 'currency']);

            return [
                'public_id' => $product->public_id,
                'title' => $product->title,
                'description' => $product->description,
                'brand' => $product->brand,
                'categoryTrail' => $this->categoryTrail->byId($product->category_id),
                'store' => ['name' => $store['name'], 'slug' => $store['slug']],
                'variants' => $variants->map(static fn (object $variant): array => [
                    'public_id' => $variant->public_id,
                    'price_minor' => $variant->price_minor,
                    'compare_at_minor' => $variant->compare_at_minor,
                    'currency' => $variant->currency,
                ])->values()->all(),
            ];
        });
    }
}
