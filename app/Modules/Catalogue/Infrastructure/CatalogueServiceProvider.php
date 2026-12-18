<?php

namespace App\Modules\Catalogue\Infrastructure;

use App\Modules\Catalogue\Application\Queries\CatalogueWishlistProducts;
use App\Modules\Catalogue\Application\Queries\RecentFollowedStoreProducts;
use App\Modules\Catalogue\Application\Queries\StorefrontImages;
use App\Modules\Catalogue\Contracts\FollowedStoreProducts;
use App\Modules\Catalogue\Contracts\ProductImageUrls;
use App\Modules\Catalogue\Contracts\WishlistProducts;
use Illuminate\Support\ServiceProvider;

final class CatalogueServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProductImageUrls::class, StorefrontImages::class);
        $this->app->bind(WishlistProducts::class, CatalogueWishlistProducts::class);
        $this->app->bind(FollowedStoreProducts::class, RecentFollowedStoreProducts::class);
    }
}
