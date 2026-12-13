<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Http\Controllers;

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
    public function __construct(private CustomerWishlist $wishlist) {}

    public function index(Request $request): Response|RedirectResponse
    {
        return $this->asCustomer($request, function (int $customerId) use ($request): Response {
            $before = $this->readCursor($request, $customerId);
            $page = $this->wishlist->page($customerId, $before);
            $locale = Locale::fromCode(app()->getLocale())->value;
            $index = $locale.'.storefront.wishlist.index';

            return Inertia::render('Storefront/Wishlist', [
                'items' => array_map(static fn (array $item): array => [
                    'publicId' => $item['public_id'],
                    'title' => $item['title'],
                    'href' => $item['available'] ? route($locale.'.storefront.product', ['publicId' => $item['public_id']]) : null,
                    'removeHref' => route($locale.'.storefront.wishlist.destroy', ['publicId' => $item['public_id']]),
                ], $page['items']),
                'firstHref' => $before === null ? null : route($index),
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
        return $this->asCustomer($request, function (int $customerId) use ($publicId): RedirectResponse {
            $this->wishlist->remove($customerId, $publicId);

            return $this->redirectToList('removed');
        });
    }

    /** @param Closure(int): (Response|RedirectResponse) $action */
    private function asCustomer(Request $request, Closure $action): Response|RedirectResponse
    {
        abort_if($request->user('staff') !== null, 403);
        $user = $request->user('web');
        if ($user === null) {
            return redirect()->route(Locale::fromCode(app()->getLocale())->value.'.login');
        }

        $customerId = $user->getAuthIdentifier();
        abort_unless(is_int($customerId), 403);

        try {
            return $action($customerId);
        } catch (WishlistAccessDenied|UserNotFound) {
            abort(403);
        }
    }

    private function readCursor(Request $request, int $customerId): ?int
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

        return $id;
    }

    private function redirectToList(string $status): RedirectResponse
    {
        return redirect()->route(Locale::fromCode(app()->getLocale())->value.'.storefront.wishlist.index', status: 303)
            ->with('wishlistStatus', $status);
    }
}
