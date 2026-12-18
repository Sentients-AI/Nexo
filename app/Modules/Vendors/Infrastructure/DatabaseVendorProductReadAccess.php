<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Infrastructure;

use App\Modules\Identity\Contracts\UserNotFound;
use App\Modules\Identity\Contracts\Users;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorProductManagement;
use App\Modules\Vendors\Contracts\VendorProductReadAccess;
use App\Modules\Vendors\Domain\MemberStatus;
use App\Modules\Vendors\Domain\Permission;
use App\Modules\Vendors\Domain\Vendor;
use App\Modules\Vendors\Domain\VendorMember;
use App\Modules\Vendors\Domain\VendorStatus;
use Illuminate\Support\Facades\DB;

final readonly class DatabaseVendorProductReadAccess implements VendorProductManagement, VendorProductReadAccess
{
    public function __construct(private Users $users) {}

    public function allowsManagement(VendorContext $context, bool $draft): bool
    {
        return Permission::ManageProducts->allows($context->role)
            && $this->allows($context)
            && ($draft || Vendor::query()->whereKey($context->vendorId)->sharedLock()->value('status') === VendorStatus::Approved);
    }

    public function allows(VendorContext $context): bool
    {
        if (DB::transactionLevel() === 0 || ! Permission::ReadProducts->allows($context->role)) {
            return false;
        }

        try {
            if ($this->users->platformRole($context->userId) !== null) {
                return false;
            }
        } catch (UserNotFound) {
            return false;
        }

        $vendor = Vendor::query()->sharedLock()->find($context->vendorId);
        if ($vendor === null || $vendor->status === VendorStatus::Suspended) {
            return false;
        }

        // Use a current read. Membership writers lock the same vendor first.
        return VendorMember::query()->where('vendor_id', $context->vendorId)
            ->whereKey($context->memberId)
            ->where('user_id', $context->userId)
            ->where('role', $context->role->value)
            ->where('status', MemberStatus::Active->value)
            ->sharedLock()->first(['id']) !== null;
    }
}
