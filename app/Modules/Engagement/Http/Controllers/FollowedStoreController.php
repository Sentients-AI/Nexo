<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Http\Controllers;

use App\Modules\Engagement\Application\CustomerStoreFollows;
use App\Modules\Engagement\Application\FollowedStoreFeed;
use App\Modules\Engagement\Application\StoreFollowAccessDenied;
use App\Modules\Identity\Contracts\UserNotFound;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;

final readonly class FollowedStoreController
{
    public function __construct(private CustomerStoreFollows $follows, private FollowedStoreFeed $feed) {}

    public function index(Request $request): Response|RedirectResponse
    {
        return $this->asCustomer($request, function (int $customerId) use ($request): Response {
            $feed = $this->feed->forCustomer($customerId);
            $locale = app()->getLocale();

            return Inertia::render('Storefront/FollowedStores', [
                'stores' => array_map(static fn (array $store): array => [
                    'name' => $store['name'],
                    'href' => $store['slug'] === null ? null : route($locale.'.storefront.store', ['slug' => $store['slug']]),
                    'token' => Crypt::encryptString('follow:'.$customerId.':'.$store['id']),
                ], $feed['stores']),
                'products' => array_map(static fn (array $product): array => [
                    'title' => $product['title'],
                    'price' => ['amount' => $product['price_minor'], 'currency' => $product['currency']],
                    'href' => route($locale.'.storefront.product', ['publicId' => $product['public_id']]),
                ], $feed['products']),
                'status' => $request->session()->get('followStatus'),
            ]);
        });
    }

    public function store(Request $request, string $slug): Response|RedirectResponse
    {
        return $this->asCustomer($request, function (int $customerId) use ($slug): RedirectResponse {
            abort_unless($this->follows->followBySlug($customerId, $slug), 404);

            return $this->redirectToFeed('followed');
        });
    }

    public function destroy(Request $request): Response|RedirectResponse
    {
        return $this->asCustomer($request, function (int $customerId) use ($request): RedirectResponse {
            $token = $request->input('follow');
            abort_unless(is_string($token), 404);

            try {
                $value = Crypt::decryptString($token);
            } catch (DecryptException) {
                abort(404);
            }

            $prefix = 'follow:'.$customerId.':';
            abort_unless(str_starts_with($value, $prefix), 404);
            $id = filter_var(substr($value, strlen($prefix)), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            abort_if($id === false, 404);

            $this->follows->unfollow($customerId, $id);

            return $this->redirectToFeed('unfollowed');
        });
    }

    /** @param Closure(int): (Response|RedirectResponse) $action */
    private function asCustomer(Request $request, Closure $action): Response|RedirectResponse
    {
        abort_if($request->user('staff') !== null, 403);
        $user = $request->user('web');
        if ($user === null) {
            return redirect()->route(app()->getLocale().'.login');
        }

        $customerId = $user->getAuthIdentifier();
        abort_unless(is_int($customerId), 403);

        try {
            return $action($customerId);
        } catch (StoreFollowAccessDenied|UserNotFound) {
            abort(403);
        }
    }

    private function redirectToFeed(string $status): RedirectResponse
    {
        return redirect()->route(app()->getLocale().'.storefront.following.index', status: 303)
            ->with('followStatus', $status);
    }
}
