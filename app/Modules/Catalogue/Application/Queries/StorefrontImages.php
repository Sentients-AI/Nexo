<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Catalogue\Contracts\ProductImageUrls;
use App\Modules\Vendors\Contracts\VendorApproval;
use Illuminate\Support\Facades\DB;

final readonly class StorefrontImages implements ProductImageUrls
{
    public function __construct(private VendorApproval $vendors) {}

    public function forProducts(array $publicIds): array
    {
        if ($publicIds === []) {
            return [];
        }

        return DB::transaction(function () use ($publicIds): array {
            $rows = SellableProductRows::query()->join('product_images', 'products.id', '=', 'product_images.product_id')
                ->whereIn('products.public_id', $publicIds)->orderBy('product_images.position')
                ->get(['products.vendor_id', 'products.public_id', 'product_images.path']);
            $vendors = $this->vendors->approvedIds($rows->pluck('vendor_id')->unique()->values()->all());
            $urls = [];
            foreach ($rows as $row) {
                if (in_array($row->vendor_id, $vendors, true)) {
                    $urls[$row->public_id][] = route('product.photo', ['publicId' => $row->public_id, 'photo' => $row->path], false);
                }
            }

            return $urls;
        });
    }
}
