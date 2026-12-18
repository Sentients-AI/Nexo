<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers;

use App\Modules\Catalogue\Application\Queries\FindStorefrontProduct;
use App\Modules\Catalogue\Contracts\ProductImageUrls;
use Inertia\Inertia;
use Inertia\Response;

final readonly class StorefrontProductController
{
    public function __construct(private ProductImageUrls $images, private FindStorefrontProduct $products) {}

    public function __invoke(string $publicId): Response
    {
        $product = $this->products->byPublicId($publicId);
        abort_if($product === null || $product['variants'] === [], 404);

        $variants = $product['variants'];
        $first = $variants[0];
        $compareAt = count($variants) === 1 ? $first['compare_at_minor'] : null;

        return Inertia::render('Storefront/Product', [
            'publicId' => $publicId,
            'productImages' => $this->images->forProducts([$publicId]),
            'categoryTrail' => $product['categoryTrail'],
            'store' => [
                'name' => $product['store']['name'],
                'href' => route(app()->getLocale().'.storefront.store', ['slug' => $product['store']['slug']]),
            ],
            'product' => [
                'title' => $product['title'],
                'description' => $product['description'],
                'brand' => $product['brand'],
                'price' => ['amount' => $first['price_minor'], 'currency' => $first['currency']],
                'compareAt' => $compareAt === null ? null : ['amount' => $compareAt, 'currency' => $first['currency']],
                'hasPriceRange' => count(array_unique(array_column($variants, 'price_minor'))) > 1,
            ],
        ]);
    }
}
