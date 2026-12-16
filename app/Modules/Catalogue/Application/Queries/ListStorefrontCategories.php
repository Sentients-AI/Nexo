<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use Illuminate\Database\Query\Builder;

/** @phpstan-type Category array{public_id: string, slug: string, parent_slug: string|null, name: array{en: string, ar: string, ms: string}} */
final class ListStorefrontCategories
{
    /**
     * Return categories with parents before children and siblings ordered by
     * position, then slug. The public slugs link children to their parents.
     *
     * @return list<Category>
     */
    public function handle(): array
    {
        return $this->references(StorefrontCategoryRows::query()
            ->orderBy('category.depth')
            ->orderBy('parent.slug')
            ->orderBy('category.position')
            ->orderBy('category.slug'));
    }

    /** @return list<Category> */
    public function roots(int $limit): array
    {
        return $this->references(StorefrontCategoryRows::query()
            ->whereNull('category.parent_id')
            ->orderBy('category.position')
            ->orderBy('category.slug')
            ->limit($limit));
    }

    /** @return list<Category> */
    private function references(Builder $query): array
    {
        return $query
            ->select(['category.public_id', 'category.slug', 'parent.slug as parent_slug'])
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(category.name, '$.en')) AS name_en, JSON_UNQUOTE(JSON_EXTRACT(category.name, '$.ar')) AS name_ar, JSON_UNQUOTE(JSON_EXTRACT(category.name, '$.ms')) AS name_ms")
            ->get()
            ->map(static fn (object $category): array => [
                'public_id' => $category->public_id,
                'slug' => $category->slug,
                'parent_slug' => $category->parent_slug,
                'name' => ['en' => $category->name_en, 'ar' => $category->name_ar, 'ms' => $category->name_ms],
            ])->values()->all();
    }
}
