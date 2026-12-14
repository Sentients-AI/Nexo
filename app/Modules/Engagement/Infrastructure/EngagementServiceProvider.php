<?php

namespace App\Modules\Engagement\Infrastructure;

use App\Modules\Engagement\Application\CustomerStoreFollows;
use App\Modules\Engagement\Contracts\StoreFollowControl;
use Illuminate\Support\ServiceProvider;

final class EngagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(StoreFollowControl::class, CustomerStoreFollows::class);
    }
}
