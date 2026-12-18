<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Contracts;

interface ProductImageUrls
{
    /**
     * @param  list<string>  $publicIds
     * @return array<string, list<string>>
     */
    public function forProducts(array $publicIds): array;
}
