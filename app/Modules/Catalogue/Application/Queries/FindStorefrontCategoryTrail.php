<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use Illuminate\Database\Query\Builder;

/** @phpstan-type Trail list<array{slug: string, name: array{en: string, ar: string, ms: string}}> */
final class FindStorefrontCategoryTrail
{
    /** @return Trail */
    public function bySlug(string $slug): array
    {
        return $this->read(StorefrontCategoryRows::query()->where('category.slug', $slug));
    }

    /** @return Trail */
    public function byId(int $id): array
    {
        return $this->read(StorefrontCategoryRows::query()->where('category.id', $id));
    }

    /** @return Trail */
    private function read(Builder $query): array
    {
        $row = $query->first([
            'category.slug', 'category.name',
            'parent.slug as parent_slug', 'parent.name as parent_name',
            'grandparent.slug as grandparent_slug', 'grandparent.name as grandparent_name',
        ]);
        if ($row === null) {
            return [];
        }

        $trail = [];
        foreach ([
            [$row->grandparent_slug, $row->grandparent_name],
            [$row->parent_slug, $row->parent_name],
            [$row->slug, $row->name],
        ] as [$slug, $name]) {
            if ($slug !== null) {
                $translations = json_decode($name, true, flags: JSON_THROW_ON_ERROR);
                $trail[] = [
                    'slug' => $slug,
                    'name' => ['en' => $translations['en'], 'ar' => $translations['ar'], 'ms' => $translations['ms']],
                ];
            }
        }

        return $trail;
    }
}
