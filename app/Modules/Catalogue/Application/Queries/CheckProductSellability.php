<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Vendors\Contracts\VendorApproval;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class CheckProductSellability
{
    public function __construct(private VendorApproval $vendors) {}

    /**
     * Evaluate FR-CAT-05 in one MySQL REPEATABLE READ snapshot. A caller
     * already in a transaction uses its existing snapshot. The result is
     * advisory for reads and does not reserve or authorize a later write.
     */
    public function byPublicId(string $publicId): bool
    {
        return DB::transaction(function () use ($publicId): bool {
            $vendorId = DB::table('products')
                ->where('public_id', $publicId)
                ->where('status', 'active')
                ->whereNull('blocked_at')
                ->whereExists(fn (Builder $variants): Builder => $variants
                    ->selectRaw('1')
                    ->from('variants')
                    ->whereColumn('variants.product_id', 'products.id')
                    ->where('variants.is_active', true))
                ->value('vendor_id');

            return is_int($vendorId) && $this->vendors->isApproved($vendorId);
        });
    }
}
