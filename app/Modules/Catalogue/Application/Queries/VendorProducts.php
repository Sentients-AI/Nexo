<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorProductReadAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

final readonly class VendorProducts
{
    public function __construct(private VendorProductReadAccess $access) {}

    /** @return Paginator<int, stdClass> */
    public function list(?VendorContext $context, int $page): Paginator
    {
        return DB::transaction(fn (): Paginator => $this->scoped($context)
            ->orderBy('public_id')->sharedLock()
            ->simplePaginate(25, ['public_id', 'title', 'status'], 'page', $page));
    }

    public function find(?VendorContext $context, string $publicId): ?stdClass
    {
        return DB::transaction(fn (): ?stdClass => $this->scoped($context)->where('public_id', $publicId)
            ->sharedLock()->first(['title', 'description', 'brand', 'status']));
    }

    private function scoped(?VendorContext $context): Builder
    {
        if ($context === null || ! $this->access->allows($context)) {
            throw new AuthorizationException;
        }

        return DB::table('products')->where('vendor_id', $context->vendorId);
    }
}
