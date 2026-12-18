<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorProductManagement;
use App\Modules\Vendors\Contracts\VendorProductReadAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

final readonly class VendorProducts
{
    public function __construct(private VendorProductReadAccess $access, private VendorProductManagement $management) {}

    /** @return Paginator<int, stdClass> */
    public function list(?VendorContext $context, int $page): Paginator
    {
        return DB::transaction(fn (): Paginator => $this->scoped($context)
            ->orderBy('public_id')->sharedLock()
            ->simplePaginate(25, ['public_id', 'title', 'status'], 'page', $page));
    }

    public function find(?VendorContext $context, string $publicId): ?stdClass
    {
        return DB::transaction(function () use ($context, $publicId): ?stdClass {
            $product = $this->scoped($context)->where('public_id', $publicId)
                ->sharedLock()->first(['public_id', 'title', 'description', 'brand', 'status', 'blocked_at']);
            if ($product !== null && $context !== null) {
                $product->canManageImages = $product->blocked_at === null && $this->management->allowsManagement($context, $product->status === 'draft');
                unset($product->blocked_at);
            }

            return $product;
        });
    }

    private function scoped(?VendorContext $context): Builder
    {
        if ($context === null || ! $this->access->allows($context)) {
            throw new AuthorizationException;
        }

        return DB::table('products')->where('vendor_id', $context->vendorId);
    }
}
