<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Contracts;

interface VendorApproval
{
    /**
     * Reads approval on the default connection, participating in any caller
     * transaction. Missing vendors are treated as unapproved.
     */
    public function isApproved(int $vendorId): bool;

    /**
     * Same approval rules and connection as isApproved().
     *
     * @param  list<int>  $vendorIds
     * @return list<int>
     */
    public function approvedIds(array $vendorIds): array;
}
