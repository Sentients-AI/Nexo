<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Application;

use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Domain\MemberStatus;
use App\Modules\Vendors\Domain\Vendor;
use App\Modules\Vendors\Domain\VendorMember;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Internal roster read, including membership history. */
final class ListVendorMembers
{
    /** @return Collection<int, VendorMember> */
    public function handle(?VendorContext $context = null): Collection
    {
        if ($context === null) {
            throw new MissingVendorContext('Listing vendor members requires a vendor context.');
        }

        return DB::transaction(function () use ($context): Collection {
            // Lock the vendor first, as membership mutations do. Locking reads
            // also avoid an older snapshot in a caller-owned transaction.
            $vendor = Vendor::query()->sharedLock()->find($context->vendorId);
            if ($vendor === null || ! $vendor->canOperate()) {
                throw new InvalidVendorContext('The vendor is ineligible for this operation.');
            }

            $members = VendorMember::query()->where('vendor_id', $context->vendorId);
            $member = (clone $members)->whereKey($context->memberId)
                ->where('user_id', $context->userId)
                ->where('role', $context->role->value)
                ->where('status', MemberStatus::Active->value)
                ->sharedLock()
                ->first();

            if ($member === null) {
                throw new InvalidVendorContext('The vendor context does not match an active membership.');
            }

            return $members->orderBy('id')->sharedLock()->get();
        });
    }
}
