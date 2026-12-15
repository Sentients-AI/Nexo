<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http;

use App\Shared\Localization\Locale;
use Illuminate\Http\Request;

final class StorefrontListingCursor
{
    public static function fromRequest(Request $request): ?string
    {
        $cursor = $request->query('after');
        if ($cursor === null) {
            return null;
        }

        abort_unless(is_string($cursor) && preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/', $cursor) === 1, 404);

        return $cursor;
    }

    /**
     * @param  'category'|'store'  $page
     * @return array<string, string>|null
     */
    public static function languageLinks(string $page, string $slug, ?string $cursor): ?array
    {
        if ($cursor === null) {
            return null;
        }

        $links = [];
        foreach (Locale::cases() as $locale) {
            $links[$locale->value] = route($locale->value.'.storefront.'.$page, ['slug' => $slug, 'after' => $cursor], absolute: false);
        }

        return $links;
    }
}
