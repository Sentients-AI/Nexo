<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application;

use App\Modules\Engagement\Contracts\StoreFollowControl;
use App\Modules\Identity\Contracts\PlatformRole;
use App\Modules\Identity\Contracts\UserNotFound;
use App\Modules\Identity\Contracts\Users;
use App\Modules\Vendors\Contracts\VendorApproval;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final readonly class CustomerStoreFollows implements StoreFollowControl
{
    public function __construct(private Users $users, private VendorApproval $vendors) {}

    public function follow(int $customerId, int $vendorId): bool
    {
        return $this->followApprovedStore($customerId, fn (): ?int => $this->vendors->isApproved($vendorId) ? $vendorId : null);
    }

    public function followBySlug(int $customerId, string $slug): bool
    {
        return $this->followApprovedStore($customerId, function () use ($slug): ?int {
            $store = $this->vendors->approvedStoreBySlug($slug);

            return $store !== null && $store['slug'] === $slug ? $store['id'] : null;
        });
    }

    /** @param Closure(): (int|null) $resolve */
    private function followApprovedStore(int $customerId, Closure $resolve): bool
    {
        return DB::transaction(function () use ($customerId, $resolve): bool {
            $this->requireCustomer($this->users->lockForUpdate($customerId)->platformRole);
            $vendorId = $resolve();
            if ($vendorId === null) {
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

    public function removalToken(int $customerId, string $slug): ?string
    {
        try {
            return DB::transaction(function () use ($customerId, $slug): ?string {
                if ($this->users->platformRole($customerId) !== null) {
                    return null;
                }

                $store = $this->vendors->approvedStoreBySlug($slug);
                if ($store === null || $store['slug'] !== $slug || ! $this->follows($customerId)->where('vendor_id', $store['id'])->exists()) {
                    return null;
                }

                return StoreFollowToken::encode($customerId, $store['id']);
            });
        } catch (UserNotFound) {
            return null;
        }
    }

    /** @return list<int> */
    public function vendorIds(int $customerId): array
    {
        $this->requireCustomer($this->users->platformRole($customerId));

        return array_values($this->follows($customerId)->orderBy('vendor_id')->pluck('vendor_id')->all());
    }

    /**
     * Vendor IDs eligible to supply the customer's followed-store feed.
     * Temporary suspension leaves the underlying follow in place.
     *
     * @return list<int>
     */
    public function approvedVendorIds(int $customerId): array
    {
        return DB::transaction(fn (): array => $this->vendors->approvedIds($this->vendorIds($customerId)));
    }

    private function follows(int $customerId): Builder
    {
        return DB::table('store_follows')->where('customer_id', $customerId);
    }

    private function requireCustomer(?PlatformRole $role): void
    {
        if ($role !== null) {
            throw new StoreFollowAccessDenied('Following stores requires a customer account.');
        }
    }
}
