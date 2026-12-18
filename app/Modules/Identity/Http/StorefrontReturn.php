<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Shared\Localization\Locale;
use Illuminate\Http\Request;

final class StorefrontReturn
{
    private const array ACCOUNT_ROUTES = [
        'checkout' => 'checkout',
        'profile' => 'profile.edit',
        'addresses' => 'addresses.index',
        'wishlist' => 'storefront.wishlist.index',
        'following' => 'storefront.following.index',
    ];

    /** @return array{product?: string, store?: string, account?: string} */
    public static function fromRequest(Request $request): array
    {
        return self::parameters($request->query('product'), $request->query('store'), $request->query('account'));
    }

    /** @return array{product?: string, store?: string, account?: string} */
    public static function parameters(mixed $product, mixed $store, mixed $account): array
    {
        if ($account !== null) {
            return $product === null && $store === null && is_string($account) && isset(self::ACCOUNT_ROUTES[$account])
                ? ['account' => $account]
                : [];
        }

        if ($store === null && is_string($product) && preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/', $product) === 1) {
            return ['product' => $product];
        }
        if ($product === null && is_string($store) && strlen($store) <= 255
            && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $store) === 1) {
            return ['store' => $store];
        }

        return [];
    }

    /** @return array{product?: string, store?: string, account?: string} */
    public static function fromStored(mixed $parameters): array
    {
        if (! is_array($parameters)) {
            return [];
        }

        return self::parameters($parameters['product'] ?? null, $parameters['store'] ?? null, $parameters['account'] ?? null);
    }

    /**
     * @param  'login'|'register'|'forgot'  $page
     * @param  array{product?: string, store?: string, account?: string}  $parameters
     * @return array<string, string>|null
     */
    public static function languageLinks(string $page, array $parameters): ?array
    {
        if ($parameters === []) {
            return null;
        }

        $links = [];
        foreach (Locale::cases() as $locale) {
            $links[$locale->value] = route($locale->value.'.'.$page, $parameters, absolute: false);
        }

        return $links;
    }

    /** @param array{product?: string, store?: string, account?: string} $parameters */
    public static function path(Locale $locale, array $parameters): ?string
    {
        if (isset($parameters['product'])) {
            return route($locale->value.'.storefront.product', ['publicId' => $parameters['product']], absolute: false);
        }
        if (isset($parameters['store'])) {
            return route($locale->value.'.storefront.store', ['slug' => $parameters['store']], absolute: false);
        }

        $accountRoute = self::ACCOUNT_ROUTES[$parameters['account'] ?? ''] ?? null;

        return $accountRoute === null ? null : route($locale->value.'.'.$accountRoute, absolute: false);
    }
}
