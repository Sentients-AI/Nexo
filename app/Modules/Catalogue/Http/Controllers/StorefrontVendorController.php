<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers;

use App\Modules\Catalogue\Application\Queries\ListStorefrontVendorProducts;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class StorefrontVendorController
{
    public function __construct(private ListStorefrontVendorProducts $stores) {}

    public function __invoke(Request $request, string $slug): Response
    {
        $cursor = $request->query('after');
        if ($cursor !== null) {
            abort_unless(is_string($cursor) && preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/D', $cursor), 404);
        }

        $store = $this->stores->bySlug($slug, is_string($cursor) ? $cursor : null);
        abort_if($store === null, 404);

        $locale = app()->getLocale();
        $route = $locale.'.storefront.store';
        $next = $store['page']['next_cursor'];

        return Inertia::render('Storefront/VendorStore', [
            'name' => $store['name'],
            'slug' => $store['slug'],
            'products' => array_map(static fn (array $product): array => [
                'title' => $product['title'],
                'price' => ['amount' => $product['price_minor'], 'currency' => $product['currency']],
                'href' => route($locale.'.storefront.product', ['publicId' => $product['public_id']]),
            ], $store['page']['items']),
            'firstHref' => $cursor === null ? null : route($route, ['slug' => $store['slug']]),
            'nextHref' => $next === null ? null : route($route, ['slug' => $store['slug'], 'after' => $next]),
        ]);
    }
}
