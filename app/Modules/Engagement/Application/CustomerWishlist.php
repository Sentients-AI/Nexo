<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application;

use App\Modules\Catalogue\Contracts\WishlistProducts;
use App\Modules\Engagement\Contracts\WishlistControl;
use App\Modules\Identity\Contracts\PlatformRole;
use App\Modules\Identity\Contracts\UserNotFound;
use App\Modules\Identity\Contracts\Users;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class CustomerWishlist implements WishlistControl
{
    private const int PAGE_SIZE = 25;

    public function __construct(private Users $users, private WishlistProducts $products) {}

    public function isSaved(int $customerId, string $publicId): bool
    {
        return DB::transaction(function () use ($customerId, $publicId): bool {
            try {
                if ($this->users->platformRole($customerId) !== null) {
                    return false;
                }
            } catch (UserNotFound) {
                return false;
            }

            $productId = $this->products->idByPublicId($publicId);

            return $productId !== null && $this->items($customerId)->where('product_id', $productId)->exists();
        });
    }

    public function add(int $customerId, string $publicId): bool
    {
        return DB::transaction(function () use ($customerId, $publicId): bool {
            $this->requireCustomer($this->users->lockForUpdate($customerId)->platformRole);
            $productId = $this->products->idByPublicId($publicId);
            if ($productId === null || ! ($this->products->summaries([$productId])[$productId]['available'] ?? false)) {
                return false;
            }

            DB::table('wishlist_items')->upsert([
                'customer_id' => $customerId,
                'product_id' => $productId,
                'created_at' => now(),
                'updated_at' => now(),
            ], ['customer_id', 'product_id'], ['product_id']);

            return true;
        });
    }

    public function remove(int $customerId, string $publicId): void
    {
        DB::transaction(function () use ($customerId, $publicId): void {
            $this->requireCustomer($this->users->lockForUpdate($customerId)->platformRole);
            $productId = $this->products->idByPublicId($publicId);
            if ($productId !== null) {
                $this->items($customerId)->where('product_id', $productId)->delete();
            }
        });
    }

    /**
     * @return array{items: list<array{public_id: string, title: string|null, available: bool}>, next_before_id: int|null}
     */
    public function page(int $customerId, ?int $beforeProductId = null): array
    {
        return DB::transaction(function () use ($customerId, $beforeProductId): array {
            $this->requireCustomer($this->users->platformRole($customerId));
            $query = $this->items($customerId)->orderByDesc('product_id');
            if ($beforeProductId !== null) {
                $query->where('product_id', '<', $beforeProductId);
            }

            $ids = array_values($query->limit(self::PAGE_SIZE + 1)->pluck('product_id')->all());
            $pageIds = array_slice($ids, 0, self::PAGE_SIZE);
            $summaries = $this->products->summaries($pageIds);
            $items = [];

            foreach ($pageIds as $productId) {
                if (isset($summaries[$productId])) {
                    $items[] = $summaries[$productId];
                }
            }

            return [
                'items' => $items,
                'next_before_id' => count($ids) > self::PAGE_SIZE ? $pageIds[self::PAGE_SIZE - 1] : null,
            ];
        });
    }

    private function items(int $customerId): Builder
    {
        return DB::table('wishlist_items')->where('customer_id', $customerId);
    }

    private function requireCustomer(?PlatformRole $role): void
    {
        if ($role !== null) {
            throw new WishlistAccessDenied('The wishlist requires a customer account.');
        }
    }
}
