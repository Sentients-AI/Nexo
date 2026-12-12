<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use Illuminate\Support\Facades\DB;

final class ListStorefrontCategories
{
    /**
     * Return categories with parents before children and siblings ordered by
     * position, then slug. The public slugs link children to their parents.
     *
     * @return list<array{public_id: string, slug: string, parent_slug: string|null, name: array{en: string, ar: string, ms: string}}>
     */
    public function handle(): array
    {
        // Category depth is constrained to three, so there are at most two ancestors.
        $categories = DB::table('categories as category')
            ->leftJoin('categories as parent', 'parent.id', '=', 'category.parent_id')
            ->leftJoin('categories as grandparent', 'grandparent.id', '=', 'parent.parent_id')
            ->where('category.is_active', true)
            ->whereRaw('COALESCE(parent.is_active, 1) = 1')
            ->whereRaw('COALESCE(grandparent.is_active, 1) = 1')
            ->orderBy('category.depth')
            ->orderBy('parent.slug')
            ->orderBy('category.position')
            ->orderBy('category.slug')
            ->select(['category.public_id', 'category.slug', 'parent.slug as parent_slug'])
            ->selectRaw("category.name->>'$.en' AS name_en, category.name->>'$.ar' AS name_ar, category.name->>'$.ms' AS name_ms")
            ->get();

        return $categories->map(static fn (object $category): array => [
            'public_id' => $category->public_id,
            'slug' => $category->slug,
            'parent_slug' => $category->parent_slug,
            'name' => ['en' => $category->name_en, 'ar' => $category->name_ar, 'ms' => $category->name_ms],
        ])->values()->all();
    }
}
