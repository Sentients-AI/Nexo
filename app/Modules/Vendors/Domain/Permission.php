<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Domain;

enum Permission: string
{
    case AdjustStock = 'vendor.stock.adjust';
    case ManageShipping = 'vendor.shipping.manage';
    case DecideReturns = 'vendor.returns.decide';
    case ReceiveReturns = 'vendor.returns.receive';
    case CancelOrders = 'vendor.orders.cancel';
    case ViewOrders = 'vendor.orders.view';
    case FulfilOrders = 'vendor.orders.fulfil';
    case ManageProducts = 'vendor.products.manage';
    case ReadProducts = 'vendor.products.read';

    public function allows(MemberRole $role): bool
    {
        return match ($this) {
            self::ViewOrders => in_array($role, [MemberRole::Owner, MemberRole::Manager, MemberRole::Finance, MemberRole::Fulfilment, MemberRole::Support], true),
            self::DecideReturns => in_array($role, [MemberRole::Owner, MemberRole::Manager, MemberRole::Support], true),
            self::AdjustStock, self::ReceiveReturns,self::FulfilOrders => in_array($role, [MemberRole::Owner, MemberRole::Manager, MemberRole::Fulfilment], true),
            self::ManageShipping, self::CancelOrders, self::ReadProducts, self::ManageProducts => $role === MemberRole::Owner || $role === MemberRole::Manager,
        };
    }
}
