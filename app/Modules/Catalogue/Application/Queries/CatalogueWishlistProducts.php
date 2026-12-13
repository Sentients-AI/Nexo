<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Catalogue\Contracts\WishlistProducts;
use App\Modules\Vendors\Contracts\VendorApproval;
use Illuminate\Support\Facades\DB;

final readonly class CatalogueWishlistProducts implements WishlistProducts
{
    public function __construct(private VendorApproval $vendors) {}

    public function idByPublicId(string $publicId): ?int
    {
        $id = DB::table('products')->where('public_id', $publicId)->value('id');

        return is_int($id) ? $id : null;
    }

    public function summaries(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $sellable = SellableProductRows::query()
            ->whereIn('products.id', $productIds)
            ->pluck('products.vendor_id', 'products.id');
        $approved = array_fill_keys($this->vendors->approvedIds($sellable->unique()->values()->all()), true);
        $summaries = [];

        foreach (DB::table('products')->whereIn('id', $productIds)->get(['id', 'public_id', 'title']) as $product) {
            $vendorId = $sellable->get($product->id);
            $available = is_int($vendorId) && isset($approved[$vendorId]);
            $summaries[$product->id] = [
                'public_id' => $product->public_id,
                'title' => $available ? $product->title : null,
                'available' => $available,
            ];
        }

        return $summaries;
    }
}
