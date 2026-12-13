<?php

namespace App\Modules\Catalogue\Infrastructure;

use App\Modules\Catalogue\Application\Queries\CatalogueWishlistProducts;
use App\Modules\Catalogue\Contracts\WishlistProducts;
use Illuminate\Support\ServiceProvider;

final class CatalogueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WishlistProducts::class, CatalogueWishlistProducts::class);
    }
}
