<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Http\Controllers;

use App\Modules\Catalogue\Contracts\ProductImageUrls;
use App\Modules\Engagement\Application\CustomerWishlist;
use App\Modules\Engagement\Application\WishlistAccessDenied;
use App\Modules\Identity\Contracts\UserNotFound;
use App\Shared\Localization\Locale;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;

final readonly class WishlistController
{
    public function __construct(private ProductImageUrls $images, private CustomerWishlist $wishlist) {}

    public function index(Request $request): Response|RedirectResponse
    {
        return $this->asCustomer($request, function (int $customerId) use ($request): Response|RedirectResponse {
            $cursor = $this->readCursor($request, $customerId);
            $page = $this->wishlist->page($customerId, $cursor['id'] ?? null);
            $locale = Locale::fromCode(app()->getLocale())->value;
            $index = $locale.'.storefront.wishlist.index';

            if ($cursor !== null && $page['items'] === []) {
                $request->session()->keep('wishlistStatus');

                return redirect()->route($index);
            }
            $returnPage = $cursor === null ? [] : ['before' => $cursor['token']];

            return Inertia::render('Storefront/Wishlist', [
                'productImages' => $this->images->forProducts(array_column(array_filter($page['items'], static fn (array $item): bool => $item['available']), 'public_id')),
                'items' => array_map(static fn (array $item): array => [
                    'publicId' => $item['public_id'],
                    'title' => $item['title'],
                    'href' => $item['available'] ? route($locale.'.storefront.product', ['publicId' => $item['public_id']]) : null,
                    'removeHref' => route($locale.'.storefront.wishlist.destroy', ['publicId' => $item['public_id'], ...$returnPage]),
                ], $page['items']),
                'languageLinks' => $cursor === null ? null : $this->languageLinks($cursor['token']),
                'firstHref' => $cursor === null ? null : route($index),
                'nextHref' => $page['next_before_id'] === null ? null : route($index, [
                    'before' => Crypt::encryptString('wishlist:'.$customerId.':'.$page['next_before_id']),
                ]),
                'status' => $request->session()->get('wishlistStatus'),
            ]);
        });
    }

    public function store(Request $request, string $publicId): Response|RedirectResponse
    {
        return $this->asCustomer($request, function (int $customerId) use ($publicId): RedirectResponse {
            abort_unless($this->wishlist->add($customerId, $publicId), 404);

            return $this->redirectToList('saved');
        });
    }

    public function destroy(Request $request, string $publicId): Response|RedirectResponse
    {
        return $this->asCustomer($request, function (int $customerId) use ($request, $publicId): RedirectResponse {
            $cursor = $this->readCursor($request, $customerId);
            $this->wishlist->remove($customerId, $publicId);

            return $this->redirectToList('removed', $cursor['token'] ?? null);
        });
    }

    /** @param Closure(int): (Response|RedirectResponse) $action */
    private function asCustomer(Request $request, Closure $action): Response|RedirectResponse
    {
        abort_if($request->user('staff') !== null, 403);
        $user = $request->user('web');
        if ($user === null) {
            $return = $request->isMethod('GET') || $request->isMethod('HEAD') ? ['account' => 'wishlist'] : [];

            return redirect()->route(Locale::fromCode(app()->getLocale())->value.'.login', $return);
        }

        $customerId = $user->getAuthIdentifier();
        abort_unless(is_int($customerId), 403);

        try {
            return $action($customerId);
        } catch (WishlistAccessDenied|UserNotFound) {
            abort(403);
        }
    }

    /** @return array{id: int, token: string}|null */
    private function readCursor(Request $request, int $customerId): ?array
    {
        $cursor = $request->query('before');
        if ($cursor === null) {
            return null;
        }
        abort_unless(is_string($cursor), 404);

        try {
            $value = Crypt::decryptString($cursor);
        } catch (DecryptException) {
            abort(404);
        }

        $prefix = 'wishlist:'.$customerId.':';
        abort_unless(str_starts_with($value, $prefix), 404);
        $id = filter_var(substr($value, strlen($prefix)), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        return ['id' => $id, 'token' => $cursor];
    }

    /** @return array<string, string> */
    private function languageLinks(string $cursor): array
    {
        $links = [];
        foreach (Locale::cases() as $locale) {
            $links[$locale->value] = route($locale->value.'.storefront.wishlist.index', ['before' => $cursor], absolute: false);
        }

        return $links;
    }

    private function redirectToList(string $status, ?string $cursor = null): RedirectResponse
    {
        $parameters = $cursor === null ? [] : ['before' => $cursor];

        return redirect()->route(Locale::fromCode(app()->getLocale())->value.'.storefront.wishlist.index', $parameters, status: 303)
            ->with('wishlistStatus', $status);
    }
}
