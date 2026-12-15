<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Shared\Localization\Locale;
use Illuminate\Http\Request;

final class StorefrontReturn
{
    /** @return array{product?: string, store?: string} */
    public static function fromRequest(Request $request): array
    {
        return self::parameters($request->query('product'), $request->query('store'));
    }

    /** @return array{product?: string, store?: string} */
    public static function parameters(mixed $product, mixed $store): array
    {
        if ($store === null && is_string($product) && preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/', $product) === 1) {
            return ['product' => $product];
        }
        if ($product === null && is_string($store) && strlen($store) <= 255
            && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $store) === 1) {
            return ['store' => $store];
        }

        return [];
    }

    /**
     * @param  'login'|'register'  $page
     * @param  array{product?: string, store?: string}  $parameters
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

    /** @param array{product?: string, store?: string} $parameters */
    public static function path(Locale $locale, array $parameters): ?string
    {
        if (isset($parameters['product'])) {
            return route($locale->value.'.storefront.product', ['publicId' => $parameters['product']], absolute: false);
        }
        if (isset($parameters['store'])) {
            return route($locale->value.'.storefront.store', ['slug' => $parameters['store']], absolute: false);
        }

        return null;
    }
}
