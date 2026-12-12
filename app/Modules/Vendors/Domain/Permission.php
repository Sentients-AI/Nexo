<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Domain;

enum Permission: string
{
    case ReadProducts = 'vendor.products.read';

    public function allows(MemberRole $role): bool
    {
        return match ($this) {
            self::ReadProducts => $role === MemberRole::Owner || $role === MemberRole::Manager,
        };
    }
}
