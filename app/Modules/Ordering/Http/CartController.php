<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Http;

use App\Modules\Catalogue\Contracts\ProductImageUrls;
use App\Modules\Identity\Contracts\CheckoutAddresses;
use App\Modules\Ordering\Application\DemoCheckout;
use App\Modules\Ordering\Application\ShoppingCart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final readonly class CartController
{
    public function __construct(private ShoppingCart $cart) {}

    private function customer(Request $request): ?int
    {
        $user = $request->user('web');
        abort_if($request->user('staff') || $user?->getAttribute('platform_role') !== null, 403);

        return $user?->getAuthIdentifier();
    }

    public function show(Request $request, ProductImageUrls $images, CheckoutAddresses $addresses, DemoCheckout $demo): Response|RedirectResponse
    {
        $user = $this->customer($request);
        $checkout = $request->routeIs('*.checkout');
        $summary = $this->cart->summary($user, $request->session()->get('guestCart'));
        if ($checkout && ! $summary['ready']) {
            return redirect()->route(app()->getLocale().'.cart');
        }
        $ids = [];
        foreach ($summary['groups'] as $lines) {
            foreach ($lines as $line) {
                if ($line['product']) {
                    $ids[] = $line['product'];
                }
            }
        }
        $verified = $user && $request->user()?->hasVerifiedEmail();
        if ($checkout && $user && ! $verified) {
            $request->session()->put('registrationShoppingReturn', ['customer' => $user, 'account' => 'checkout']);
        }

        $targets = $checkout && $verified ? $addresses->forCustomer($user) : [];
        $quotes = [];
        if (DemoCheckout::enabled() && $verified) {
            foreach ($targets as $target) {
                $quote = $demo->quote($user, (int) $target['id']);
                $quotes[$target['id']] = ['stores' => array_values($quote['vendors']), 'total' => $quote['total'], 'ready' => $quote['ready'], 'token' => $quote['token']];
            }
        }

        return Inertia::render('Storefront/Cart', [
            ...$summary, 'checkout' => $checkout, 'productImages' => $images->forProducts($ids),
            'addresses' => $targets, 'quotes' => $quotes, 'checkoutKey' => DemoCheckout::enabled() ? (string) Str::uuid() : null,
        ]);
    }

    public function change(Request $request, ?string $line = null): RedirectResponse
    {
        $user = $this->customer($request);
        $delete = $request->isMethod('delete');
        $data = $delete ? [] : $request->validate([
            'variant' => $line === null ? ['required', 'ulid'] : ['prohibited'],
            'qty' => ['required', 'integer', 'between:1,20'],
            'price' => ['required', 'integer', 'min:1'],
        ]);
        $token = $request->session()->get('guestCart');
        if (! is_string($token)) {
            $token = bin2hex(random_bytes(32));
            if (! $user) {
                $request->session()->put('guestCart', $token);
            }
        }
        $this->cart->change($user, $token, $data['variant'] ?? '', (int) ($data['qty'] ?? 0), $line === null ? null : (int) $line, isset($data['price']) ? (int) $data['price'] : null);

        return redirect()->route(app()->getLocale().'.cart');
    }
}
