<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use App\Modules\Vendors\Contracts\VendorApproval;

/** @phpstan-import-type Category from ListStorefrontCategories */
final readonly class BuildStorefrontHome
{
    public function __construct(private ListStorefrontCategories $categories, private VendorApproval $vendors) {}

    /** @return array{categories: list<Category>, stores: list<array{slug: string, name: string}>} */
    public function handle(): array
    {
        return [
            'categories' => $this->categories->roots(6),
            'stores' => $this->vendors->listApprovedStores(6),
        ];
    }
}
