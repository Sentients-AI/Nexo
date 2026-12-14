<?php

use App\Modules\Catalogue\Infrastructure\CatalogueServiceProvider;
use App\Modules\Engagement\Infrastructure\EngagementServiceProvider;
use App\Modules\Identity\Infrastructure\IdentityServiceProvider;
use App\Modules\Vendors\Infrastructure\VendorsServiceProvider;
use App\Providers\AdminPanelProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    CatalogueServiceProvider::class,
    EngagementServiceProvider::class,
    IdentityServiceProvider::class,
    VendorsServiceProvider::class,
];
