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
        return $this->approvedIds([$vendorId]) !== [];
    }

    public function approvedIds(array $vendorIds): array
    {
        if ($vendorIds === []) {
            return [];
        }

        return Vendor::query()
            ->whereIntegerInRaw('id', $vendorIds)
            ->where('status', VendorStatus::Approved->value)
            ->pluck('id')->values()->all();
    }
}
