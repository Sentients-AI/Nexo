<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers;

use App\Modules\Catalogue\Application\Queries\ListStorefrontStores;
use App\Modules\Catalogue\Http\StorefrontListingCursor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class StorefrontStoresController
{
    public function __construct(private ListStorefrontStores $stores) {}

    public function __invoke(Request $request): Response
    {
        $after = $request->query('after');
        if ($after !== null) {
            abort_unless(is_string($after) && preg_match('/\A[a-z0-9-]{3,80}\z/', $after) === 1, 404);
        }

        $page = $this->stores->handle($after);
        $next = $page['next'];
        $locale = app()->getLocale();
        $directory = $locale.'.storefront.stores';
        $storeRoute = $locale.'.storefront.store';

        return Inertia::render('Storefront/Stores', [
            'stores' => array_map(static fn (array $store): array => [
                'name' => $store['name'],
                'href' => route($storeRoute, ['slug' => $store['slug']]),
            ], $page['items']),
            'firstHref' => $after === null ? null : route($directory),
            'nextHref' => $next === null ? null : route($directory, ['after' => $next]),
            'languageLinks' => StorefrontListingCursor::languageLinks('stores', null, $after),
        ]);
    }
}
