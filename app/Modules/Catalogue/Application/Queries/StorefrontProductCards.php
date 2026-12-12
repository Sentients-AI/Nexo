<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application\Queries;

use Illuminate\Database\Query\Builder;

/** @phpstan-type ProductPage array{items: list<array{public_id: string, title: string, price_minor: int, currency: string}>, next_cursor: string|null} */
final class StorefrontProductCards
{
    /**
     * The caller scopes the query and checks vendor approval before paging it.
     *
     * @return ProductPage
     */
    public static function page(Builder $products, int $limit): array
    {
        $rows = $products->select('products.public_id', 'products.title')
            ->selectSub(SellableProductRows::activeVariants()->selectRaw('MIN(variants.price_minor)'), 'price_minor')
            ->orderBy('products.public_id')
            ->limit($limit + 1)
            ->get();

        $items = $rows->take($limit)->map(static fn (object $row): array => [
            'public_id' => $row->public_id,
            'title' => $row->title,
            'price_minor' => (int) $row->price_minor,
            'currency' => 'MYR',
        ])->values()->all();

        return [
            'items' => $items,
            'next_cursor' => $rows->count() > $limit ? $items[$limit - 1]['public_id'] : null,
        ];
    }
}
