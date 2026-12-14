<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application;

use App\Modules\Catalogue\Contracts\FollowedStoreProducts;
use App\Modules\Vendors\Contracts\VendorApproval;
use Illuminate\Support\Facades\DB;

final readonly class FollowedStoreFeed
{
    public function __construct(
        private CustomerStoreFollows $follows,
        private VendorApproval $vendors,
        private FollowedStoreProducts $products,
    ) {}

    /**
     * @return array{
     *     stores: list<array{id: int, slug: string|null, name: string|null}>,
     *     products: list<array{public_id: string, title: string, price_minor: int, currency: string}>
     * }
     */
    public function forCustomer(int $customerId): array
    {
        return DB::transaction(function () use ($customerId): array {
            $ids = $this->follows->vendorIds($customerId);
            $publicStores = $this->vendors->approvedStores($ids);

            return [
                'stores' => array_map(static fn (int $id): array => [
                    'id' => $id,
                    'slug' => $publicStores[$id]['slug'] ?? null,
                    'name' => $publicStores[$id]['name'] ?? null,
                ], $ids),
                'products' => $this->products->recent(array_keys($publicStores)),
            ];
        });
    }
}
