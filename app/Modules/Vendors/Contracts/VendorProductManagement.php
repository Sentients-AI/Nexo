<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Contracts;

interface VendorProductManagement
{
    public function allowsManagement(VendorContext $context, bool $draft): bool;
}
