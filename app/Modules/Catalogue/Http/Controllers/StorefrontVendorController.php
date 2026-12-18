<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers;

use App\Modules\Catalogue\Application\Queries\ListStorefrontVendorProducts;
use App\Modules\Catalogue\Contracts\ProductImageUrls;
use App\Modules\Catalogue\Http\StorefrontListingCursor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class StorefrontVendorController
{
    public function __construct(private ProductImageUrls $images, private ListStorefrontVendorProducts $stores) {}

    public function __invoke(Request $request, string $slug): Response
    {
        $cursor = StorefrontListingCursor::fromRequest($request);

        $store = $this->stores->bySlug($slug, $cursor);
        abort_if($store === null, 404);

        $locale = app()->getLocale();
        $route = $locale.'.storefront.store';
        $next = $store['page']['next_cursor'];

        return Inertia::render('Storefront/VendorStore', [
            'name' => $store['name'],
            'slug' => $store['slug'],
            'productImages' => $this->images->forProducts(array_column($store['page']['items'], 'public_id')),
            'products' => array_map(static fn (array $product): array => [
                'title' => $product['title'],
                'price' => ['amount' => $product['price_minor'], 'currency' => $product['currency']],
                'href' => route($locale.'.storefront.product', ['publicId' => $product['public_id']]),
            ], $store['page']['items']),
            'languageLinks' => StorefrontListingCursor::languageLinks('store', $slug, $cursor),
            'firstHref' => $cursor === null ? null : route($route, ['slug' => $store['slug']]),
            'nextHref' => $next === null ? null : route($route, ['slug' => $store['slug'], 'after' => $next]),
        ]);
    }
}
