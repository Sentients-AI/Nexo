<?php

namespace App\Http\Middleware;

use App\Http\Localization\LocalizedRoutes;
use App\Modules\Engagement\Contracts\StoreFollowControl;
use App\Modules\Engagement\Contracts\WishlistControl;
use App\Modules\Ordering\Contracts\CartSession;
use App\Shared\Localization\Locale;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Define the props that are shared by default.
     *
     * Keep in sync with resources/js/types/shared.ts until ADR-0018
     * replaces it with generated types.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Closures: this middleware runs before the route's `locale:`
        // middleware, so the locale is read when the response is built.
        return [
            ...parent::share($request),
            'needsVerification' => fn (): bool => $request->user()?->hasVerifiedEmail() === false,
            'choices' => fn (): array => app(CartSession::class)->choices($request),
            'vendorOrdersEnabled' => fn (): bool => app(CartSession::class)->ordersEnabled(),
            'canViewOrders' => fn (): bool => app(CartSession::class)->canViewOrders($request),
            'cart' => fn (): array => ['count' => app(CartSession::class)->count($request)],
            'signedIn' => fn (): bool => $request->user() !== null,
            'storeFollowToken' => fn (): ?string => $this->storeFollowToken($request),
            'wishlistSaved' => fn (): bool => $this->wishlistSaved($request),
            'locale' => fn (): string => Locale::fromCode(app()->getLocale())->value,
            'direction' => fn (): string => Locale::fromCode(app()->getLocale())->direction(),
            // hreflang alternates for the head and the locale switcher. Sent
            // on every visit so client-side navigation never keeps the
            // previous page's links (M3 review).
            'alternates' => fn (): array => LocalizedRoutes::alternates($request),
        ];
    }

    private function wishlistSaved(Request $request): bool
    {
        if (! $request->routeIs('*.storefront.product') || $request->user('staff') !== null) {
            return false;
        }

        $customerId = $request->user('web')?->getAuthIdentifier();
        $publicId = $request->route('publicId');

        return is_int($customerId) && is_string($publicId) && app(WishlistControl::class)->isSaved($customerId, $publicId);
    }

    private function storeFollowToken(Request $request): ?string
    {
        if (! $request->routeIs('*.storefront.store') || $request->user('staff') !== null) {
            return null;
        }

        $customerId = $request->user('web')?->getAuthIdentifier();
        $slug = $request->route('slug');
        if (! is_int($customerId) || ! is_string($slug)) {
            return null;
        }

        return app(StoreFollowControl::class)->removalToken($customerId, $slug);
    }
}
