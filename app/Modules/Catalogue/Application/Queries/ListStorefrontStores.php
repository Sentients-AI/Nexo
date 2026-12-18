<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Vendors\Contracts\VendorApproval;

final readonly class ListStorefrontStores
{
    private const PAGE_SIZE = 24;

    public function __construct(private VendorApproval $vendors) {}

    /** @return array{items: list<array{slug: string, name: string}>, next: string|null} */
    public function handle(?string $after): array
    {
        $stores = $this->vendors->browseApprovedStores(self::PAGE_SIZE + 1, $after);

        return [
            'items' => array_slice($stores, 0, self::PAGE_SIZE),
            'next' => count($stores) > self::PAGE_SIZE ? $stores[self::PAGE_SIZE - 1]['slug'] : null,
        ];
    }
}
