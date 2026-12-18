<?php

namespace App\Modules\Vendors\Infrastructure;

use App\Modules\Identity\Contracts\ActiveMembershipCheck;
use App\Modules\Vendors\Contracts\VendorApproval;
use App\Modules\Vendors\Contracts\VendorProductManagement;
use App\Modules\Vendors\Contracts\VendorProductReadAccess;
use App\Modules\Vendors\Infrastructure\Console\AssignFirstOwnerCommand;
use App\Modules\Vendors\Infrastructure\Console\CreateVendorCommand;
use App\Modules\Vendors\Infrastructure\Console\ReassignOwnerCommand;
use Illuminate\Support\ServiceProvider;

/**
 * The Vendors module's provider (ADR-0010 §4, interpretation 1), registered
 * from bootstrap/providers.php. It registers the module's console commands,
 * and only when the application runs in the console.
 */
final class VendorsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ActiveMembershipCheck::class, DatabaseActiveMembershipCheck::class);
        $this->app->bind(VendorApproval::class, DatabaseVendorApproval::class);
        $this->app->bind(VendorProductManagement::class, DatabaseVendorProductReadAccess::class);
        $this->app->bind(VendorProductReadAccess::class, DatabaseVendorProductReadAccess::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([CreateVendorCommand::class, AssignFirstOwnerCommand::class, ReassignOwnerCommand::class]);
        }
    }
}
