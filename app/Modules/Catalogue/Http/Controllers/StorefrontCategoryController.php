<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers;

use App\Modules\Catalogue\Application\Queries\FindStorefrontCategoryTrail;
use App\Modules\Catalogue\Application\Queries\ListStorefrontCategories;
use App\Modules\Catalogue\Application\Queries\ListStorefrontCategoryProducts;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** @phpstan-type Category array{public_id: string, slug: string, parent_slug: string|null, name: array{en: string, ar: string, ms: string}} */
final readonly class StorefrontCategoryController
{
    public function __construct(private ListStorefrontCategories $categories, private ListStorefrontCategoryProducts $products, private FindStorefrontCategoryTrail $categoryTrail) {}

    public function home(): Response
    {
        return Inertia::render('Storefront/Home', ['categories' => $this->links($this->categories->roots(6), null)]);
    }

    public function index(): Response
    {
        return Inertia::render('Storefront/Categories', ['categories' => $this->links($this->categories->handle(), null)]);
    }

    public function show(Request $request, string $slug): Response
    {
        $cursor = $request->query('after');
        if ($cursor !== null) {
            abort_unless(is_string($cursor) && preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/D', $cursor), 404);
        }

        $locale = app()->getLocale();
        $trail = $this->categoryTrail->bySlug($slug);
        abort_if($trail === [], 404);
        $category = array_pop($trail);
        abort_if($category['slug'] !== $slug, 404);

        $listing = $this->products->byCategorySlug($slug, is_string($cursor) ? $cursor : null);
        abort_if($listing === null, 404);

        return Inertia::render('Storefront/Categories', [
            'title' => $category['name'][$locale] ?? $category['name']['en'],
            'categoryTrail' => $trail,
            'categories' => $this->links($this->categories->handle(), $slug),
            'products' => array_map(static fn (array $product): array => [
                'title' => $product['title'],
                'price' => ['amount' => $product['price_minor'], 'currency' => $product['currency']],
                'href' => route($locale.'.storefront.product', ['publicId' => $product['public_id']]),
            ], $listing['items']),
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
