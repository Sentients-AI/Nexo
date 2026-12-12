<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Vendors\Contracts\VendorApproval;
use Illuminate\Support\Facades\DB;

/** @phpstan-import-type ProductPage from StorefrontProductCards */
final readonly class ListStorefrontVendorProducts
{
    public function __construct(private VendorApproval $vendors) {}

    /** @return array{name: string, slug: string, page: ProductPage}|null */
    public function bySlug(string $slug, ?string $after = null): ?array
    {
        return DB::transaction(function () use ($slug, $after): ?array {
            $vendor = $this->vendors->approvedStoreBySlug($slug);
            if ($vendor === null || $vendor['slug'] !== $slug) {
                return null;
            }

            $products = SellableProductRows::query()
                ->where('products.vendor_id', $vendor['id'])
                ->whereIn('products.category_id', StorefrontCategoryRows::query()->select('category.id'));
            if ($after !== null) {
                $products->where('products.public_id', '>', $after);
            }

            return [
                'name' => $vendor['name'],
                'slug' => $vendor['slug'],
                'page' => StorefrontProductCards::page($products, 24),
            ];
        });
    }
}
