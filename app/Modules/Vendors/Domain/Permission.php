<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Domain;

enum Permission: string
{
    case ManageProducts = 'vendor.products.manage';
    case ReadProducts = 'vendor.products.read';

    public function allows(MemberRole $role): bool
    {
        return match ($this) {
            self::ReadProducts, self::ManageProducts => $role === MemberRole::Owner || $role === MemberRole::Manager,
        };
    }
}
