<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Contracts;

use App\Modules\Identity\Contracts\UserNotFound;
use App\Modules\Identity\Contracts\Users;
use App\Modules\Vendors\Domain\MemberStatus;
use App\Modules\Vendors\Domain\Permission;
use App\Modules\Vendors\Domain\Vendor;
use App\Modules\Vendors\Domain\VendorMember;
use App\Modules\Vendors\Domain\VendorStatus;
use Illuminate\Support\Facades\DB;

final readonly class VendorOrderAccess
{
    public function __construct(private Users $users) {}

    public function authorizeShipping(VendorContext $context): string
    {
        $access = $this->authorize($context, true);

        return $access['name'];
    }

    /** @return array{name:string,stock:bool,products:bool,fulfil:bool,cancel:bool,decide:bool,receive:bool} */
    public function authorize(VendorContext $context, bool $shipping = false): array
    {
        abort_if(DB::transactionLevel() === 0 || ! Permission::ViewOrders->allows($context->role), 403);
        try {
            abort_if($this->users->lockForUpdate($context->userId)->isStaff(), 403);
        } catch (UserNotFound) {
            abort(403);
        }

        $vendor = ($shipping ? Vendor::query()->lockForUpdate() : Vendor::query()->sharedLock())->find($context->vendorId);
        abort_if($vendor === null || $vendor->status === VendorStatus::Pending, 403);
        if ($shipping) {
            abort_unless($vendor->status === VendorStatus::Approved && Permission::ManageShipping->allows($context->role), 403);
        }
        $membership = VendorMember::query()->where('vendor_id', $context->vendorId)
            ->whereKey($context->memberId)->where('user_id', $context->userId)
            ->where('role', $context->role->value)->where('status', MemberStatus::Active->value)
            ->sharedLock()->first(['id']);
        abort_if($membership === null, 403);

        return [
            'name' => $vendor->name,
            'stock' => $vendor->status === VendorStatus::Approved && Permission::AdjustStock->allows($context->role),
            'products' => $vendor->status === VendorStatus::Approved && Permission::ReadProducts->allows($context->role),
            'decide' => Permission::DecideReturns->allows($context->role),
            'receive' => Permission::ReceiveReturns->allows($context->role),
            'cancel' => Permission::CancelOrders->allows($context->role),
            'fulfil' => Permission::FulfilOrders->allows($context->role),
        ];
    }
}
