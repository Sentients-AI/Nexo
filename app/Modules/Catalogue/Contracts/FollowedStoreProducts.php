<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

interface FollowedStoreProducts
{
    /**
     * @param  list<int>  $vendorIds
     * @return list<array{public_id: string, title: string, price_minor: int, currency: string}>
     */
    public function recent(array $vendorIds): array;
}
