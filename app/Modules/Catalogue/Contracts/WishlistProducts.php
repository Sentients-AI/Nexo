<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

interface WishlistProducts
{
    public function idByPublicId(string $publicId): ?int;

    /**
     * Reads participate in the caller's transaction. Unavailable products
     * retain their public ID but do not expose a title.
     *
     * @param  list<int>  $productIds
     * @return array<int, array{public_id: string, title: string|null, available: bool}>
     */
    public function summaries(array $productIds): array;
}
