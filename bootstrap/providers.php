<?php

use App\Modules\Identity\Infrastructure\IdentityServiceProvider;
use App\Modules\Vendors\Infrastructure\VendorsServiceProvider;
use App\Providers\AdminPanelProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    IdentityServiceProvider::class,
    VendorsServiceProvider::class,
];
