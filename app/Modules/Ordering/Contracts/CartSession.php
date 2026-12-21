<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Contracts;

use App\Modules\Ordering\Application\DemoCheckout;
use App\Modules\Ordering\Application\ShoppingCart;
use Illuminate\Http\Request;

final readonly class CartSession
{
    public function __construct(private ShoppingCart $cart) {}

    public function signedIn(Request $request, int $user): void
    {
        $token = $request->session()->get('guestCart');
        if (is_string($token)) {
            $this->cart->merge($user, $token);
            $request->session()->forget('guestCart');
        }
    }

    /** @return list<array{id:string,sku:string,price:int,max:int}> */
    public function choices(Request $request): array
    {
        return $request->routeIs('*.storefront.product') ? $this->cart->choices((string) $request->route('publicId')) : [];
    }

    public function ordersEnabled(): bool
    {
        return DemoCheckout::enabled();
    }

    public function canViewOrders(Request $request): bool
    {
        $user = $request->user('web');

        return DemoCheckout::enabled()
            && ! $request->user('staff')
            && $user?->hasVerifiedEmail() === true
            && $user->getAttribute('platform_role') === null;
    }

    public function count(Request $request): int
    {
        if (! $request->hasSession()) {
            return 0;
        }

        $user = $request->user('web');
        if ($request->user('staff') || $user?->getAttribute('platform_role') !== null) {
            return 0;
        }

        return $this->cart->count($user?->getAuthIdentifier(), $request->session()->get('guestCart'));
    }
}
