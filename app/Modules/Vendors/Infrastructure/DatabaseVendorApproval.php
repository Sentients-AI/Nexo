<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Infrastructure;

use App\Modules\Vendors\Contracts\VendorApproval;
use App\Modules\Vendors\Domain\Vendor;
use App\Modules\Vendors\Domain\VendorStatus;

final class DatabaseVendorApproval implements VendorApproval
{
    public function isApproved(int $vendorId): bool
    {
        return Vendor::query()
            ->whereKey($vendorId)
            ->where('status', VendorStatus::Approved->value)
            ->exists();
    }
}
