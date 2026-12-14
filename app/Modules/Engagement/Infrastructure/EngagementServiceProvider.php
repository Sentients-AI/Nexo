<?php

namespace App\Modules\Engagement\Infrastructure;

use App\Modules\Engagement\Application\CustomerStoreFollows;
use App\Modules\Engagement\Application\CustomerWishlist;
use App\Modules\Engagement\Contracts\StoreFollowControl;
use App\Modules\Engagement\Contracts\WishlistControl;
use Illuminate\Support\ServiceProvider;

final class EngagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(StoreFollowControl::class, CustomerStoreFollows::class);
        $this->app->bind(WishlistControl::class, CustomerWishlist::class);
    }
}
