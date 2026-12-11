<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Application;

use App\Modules\Identity\Contracts\UserNotFound;
use App\Modules\Identity\Contracts\Users;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Domain\VendorMember;

/**
 * Resolves the VendorContext of a user from their active membership
 * (ADR-0011 Decision 5). An internal Application operation: no route,
 * middleware or other delivery surface calls it yet.
 *
 * Returns null, never a partial or fallback context, when the user does not
 * exist, is platform staff, or has no active membership. A deactivated
 * membership is not active. The vendor's status is not considered: a member
 * of a suspended vendor still resolves, and each action checks eligibility.
 *
 * Plain reads, with no transaction and no lock: the result is a data carrier
 * that every vendor-scoped operation re-validates (amendment C). Database
 * errors propagate.
 */
final readonly class ResolveVendorContext
{
    public function __construct(private Users $users) {}

    public function handle(int $userId): ?VendorContext
    {
        try {
            if ($this->users->platformRole($userId) !== null) {
                return null;
            }
        } catch (UserNotFound) {
            return null;
        }

        $member = VendorMember::query()
            ->where('user_id', $userId)
            ->where('active_marker', 1)
            ->first(['id', 'vendor_id', 'user_id', 'role']);

        if ($member === null) {
            return null;
        }

        return new VendorContext(
            vendorId: $member->vendor_id,
            memberId: $member->id,
            userId: $member->user_id,
            role: $member->role,
        );
    }
}
