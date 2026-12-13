<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application;

use App\Modules\Identity\Contracts\PlatformRole;
use App\Modules\Identity\Contracts\Users;
use App\Modules\Vendors\Contracts\VendorApproval;
use DomainException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class CustomerStoreFollows
{
    public function __construct(private Users $users, private VendorApproval $vendors) {}

    public function follow(int $customerId, int $vendorId): bool
    {
        return DB::transaction(function () use ($customerId, $vendorId): bool {
            $this->requireCustomer($this->users->lockForUpdate($customerId)->platformRole);
            if (! $this->vendors->isApproved($vendorId)) {
                return false;
            }

            $now = now();
            DB::table('store_follows')->upsert([
                'customer_id' => $customerId,
                'vendor_id' => $vendorId,
                'created_at' => $now,
                'updated_at' => $now,
            ], ['customer_id', 'vendor_id'], ['vendor_id']);

            return true;
        });
    }

    public function unfollow(int $customerId, int $vendorId): void
    {
        DB::transaction(function () use ($customerId, $vendorId): void {
            $this->requireCustomer($this->users->lockForUpdate($customerId)->platformRole);
            $this->follows($customerId)->where('vendor_id', $vendorId)->delete();
        });
    }

    /**
     * Vendor IDs eligible to supply the customer's followed-store feed.
     * Temporary suspension leaves the underlying follow in place.
     *
     * @return list<int>
     */
    public function approvedVendorIds(int $customerId): array
    {
        return DB::transaction(function () use ($customerId): array {
            $this->requireCustomer($this->users->platformRole($customerId));
            $vendorIds = array_values($this->follows($customerId)->pluck('vendor_id')->all());

            return $this->vendors->approvedIds($vendorIds);
        });
    }

    private function follows(int $customerId): Builder
    {
        return DB::table('store_follows')->where('customer_id', $customerId);
    }

    private function requireCustomer(?PlatformRole $role): void
    {
        if ($role !== null) {
            throw new DomainException('Following stores requires a customer account.');
        }
    }
}
