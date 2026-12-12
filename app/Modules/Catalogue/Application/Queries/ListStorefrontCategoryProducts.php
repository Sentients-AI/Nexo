<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Vendors\Contracts\VendorApproval;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class ListStorefrontCategoryProducts
{
    public function __construct(private VendorApproval $vendors) {}

    /**
     * Browse a visible category and its visible descendants at one read snapshot.
     *
     * @return array{
     *     items: list<array{public_id: string, title: string, price_minor: int, currency: string}>,
     *     next_cursor: string|null
     * }|null
     */
    public function byCategorySlug(string $slug, ?string $after = null, int $limit = 24): ?array
    {
        if ($limit < 1 || $limit > 100) {
            throw new InvalidArgumentException('The category listing limit must be between 1 and 100.');
        }

        return DB::transaction(function () use ($slug, $after, $limit): ?array {
            $path = StorefrontCategoryRows::query()->where('category.slug', $slug)->value('category.path');
            if ($path === null) {
                return null;
            }

            $subtree = StorefrontCategoryRows::query()->where('category.path', 'like', $path.'%')->select('category.id');
            $products = SellableProductRows::query()->whereIn('products.category_id', $subtree);
            if ($after !== null) {
                $products->where('products.public_id', '>', $after);
            }

            // Batch only vendors with candidate products in this category.
            $vendorIds = (clone $products)->distinct()->pluck('products.vendor_id')->all();
            $approvedIds = $this->vendors->approvedIds($vendorIds);
            if ($approvedIds === []) {
                return ['items' => [], 'next_cursor' => null];
            }

            $rows = $products->whereIntegerInRaw('products.vendor_id', $approvedIds)
                ->select('products.public_id', 'products.title')
                ->selectSub(SellableProductRows::activeVariants()->selectRaw('MIN(variants.price_minor)'), 'price_minor')
                ->orderBy('products.public_id')
                ->limit($limit + 1)
                ->get();

            $items = $rows->take($limit)->map(static fn (object $row): array => [
                'public_id' => $row->public_id,
                'title' => $row->title,
                'price_minor' => (int) $row->price_minor,
                'currency' => 'MYR',
            ])->values()->all();

            return [
                'items' => $items,
                'next_cursor' => $rows->count() > $limit ? $items[$limit - 1]['public_id'] : null,
            ];
        });
    }
}
