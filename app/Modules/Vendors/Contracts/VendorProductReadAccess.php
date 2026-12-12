<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Contracts;

interface VendorProductReadAccess
{
    /** Revalidate and hold the vendor and membership for the caller's transaction. */
    public function allows(VendorContext $context): bool;
}
