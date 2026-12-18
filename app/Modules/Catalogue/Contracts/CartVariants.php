<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

use App\Modules\Catalogue\Application\Queries\SellableProductRows;
use App\Modules\Vendors\Contracts\VendorApproval;
use Illuminate\Support\Facades\DB;
use stdClass;

final readonly class CartVariants
{
    public function __construct(private VendorApproval $vendors) {}

    /** @return list<stdClass> */
    public function choices(string $publicId): array
    {
        $product = SellableProductRows::query()->where('public_id', $publicId)->first();
        if (! $product || ! $this->vendors->approvedStoreById($product->vendor_id)) {
            return [];
        }

        return array_values(DB::table('variants')->where('product_id', $product->id)->where('vendor_id', $product->vendor_id)->where('is_active', true)->orderBy('price_minor')->orderBy('id')->get()->all());
    }

    public function find(int|string $key): ?stdClass
    {
        $row = DB::table('variants')->where(is_int($key) ? 'id' : 'public_id', $key)->where('is_active', true)->first();
        if (! $row) {
            return null;
        }
        $product = SellableProductRows::query()->where('id', $row->product_id)->first();
        $store = $this->vendors->approvedStoreById($row->vendor_id);
        if (! $product || ! $store) {
            return null;
        }

        return (object) ['id' => $row->id, 'variant' => $row->public_id, 'sku' => $row->sku, 'price' => $row->price_minor, 'product' => $product->public_id, 'title' => $product->title, 'shop' => $store['name'], 'slug' => $store['slug']];
    }
}
