<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Catalogue\Contracts\FollowedStoreProducts;
use App\Modules\Vendors\Contracts\VendorApproval;
use Illuminate\Support\Facades\DB;

final readonly class RecentFollowedStoreProducts implements FollowedStoreProducts
{
    public function __construct(private VendorApproval $vendors) {}

    public function recent(array $vendorIds): array
    {
        return DB::transaction(function () use ($vendorIds): array {
            $approved = $this->vendors->approvedIds($vendorIds);
            if ($approved === []) {
                return [];
            }

            $products = SellableProductRows::query()
                ->whereIn('products.vendor_id', $approved)
                ->whereIn('products.category_id', StorefrontCategoryRows::query()->select('category.id'))
                ->orderByRaw('COALESCE(products.published_at, products.created_at) DESC');

            return StorefrontProductCards::page($products, 24)['items'];
        });
    }
}
