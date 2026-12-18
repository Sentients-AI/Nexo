<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers;

use App\Modules\Catalogue\Application\Queries\BuildStorefrontHome;
use App\Modules\Catalogue\Application\Queries\FindStorefrontCategoryTrail;
use App\Modules\Catalogue\Application\Queries\ListStorefrontCategories;
use App\Modules\Catalogue\Application\Queries\ListStorefrontCategoryProducts;
use App\Modules\Catalogue\Contracts\ProductImageUrls;
use App\Modules\Catalogue\Http\StorefrontListingCursor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** @phpstan-type Category array{public_id: string, slug: string, parent_slug: string|null, name: array{en: string, ar: string, ms: string}} */
final readonly class StorefrontCategoryController
{
    public function __construct(private ProductImageUrls $images, private ListStorefrontCategories $categories, private ListStorefrontCategoryProducts $products, private FindStorefrontCategoryTrail $categoryTrail) {}

    public function home(BuildStorefrontHome $home): Response
    {
        $discovery = $home->handle();
        $storeRoute = app()->getLocale().'.storefront.store';

        return Inertia::render('Storefront/Home', [
            'categories' => $this->links($discovery['categories'], null),
            'stores' => array_map(static fn (array $store): array => [
                'name' => $store['name'],
                'href' => route($storeRoute, ['slug' => $store['slug']]),
            ], $discovery['stores']),
        ]);
    }

    public function index(): Response
    {
        return Inertia::render('Storefront/Categories', ['categories' => $this->links($this->categories->handle(), null)]);
    }

    public function show(Request $request, string $slug): Response
    {
        $cursor = StorefrontListingCursor::fromRequest($request);

        $locale = app()->getLocale();
        $trail = $this->categoryTrail->bySlug($slug);
        abort_if($trail === [], 404);
        $category = array_pop($trail);
        abort_if($category['slug'] !== $slug, 404);

        $listing = $this->products->byCategorySlug($slug, $cursor);
        abort_if($listing === null, 404);

        return Inertia::render('Storefront/Categories', [
            'title' => $category['name'][$locale] ?? $category['name']['en'],
            'categoryTrail' => $trail,
            'categories' => $this->links($this->categories->handle(), $slug),
            'productImages' => $this->images->forProducts(array_column($listing['items'], 'public_id')),
            'products' => array_map(static fn (array $product): array => [
                'title' => $product['title'],
                'price' => ['amount' => $product['price_minor'], 'currency' => $product['currency']],
                'href' => route($locale.'.storefront.product', ['publicId' => $product['public_id']]),
            ], $listing['items']),
            'languageLinks' => StorefrontListingCursor::languageLinks('category', $slug, $cursor),
            'firstHref' => $cursor === null ? null : route($locale.'.storefront.category', ['slug' => $slug]),
            'nextHref' => $listing['next_cursor'] === null ? null : route($locale.'.storefront.category', [
                'slug' => $slug, 'after' => $listing['next_cursor'],
            ]),
        ]);
    }

    /**
     * @param  list<Category>  $tree
     * @return list<array{name: string, href: string}>
     */
    private function links(array $tree, ?string $parent): array
    {
        $locale = app()->getLocale();
        $links = [];
        foreach ($tree as $category) {
            if ($category['parent_slug'] === $parent) {
                $links[] = [
                    'name' => $category['name'][$locale] ?? $category['name']['en'],
                    'href' => route($locale.'.storefront.category', ['slug' => $category['slug']]),
                ];
            }
        }

        return $links;
    }
}
