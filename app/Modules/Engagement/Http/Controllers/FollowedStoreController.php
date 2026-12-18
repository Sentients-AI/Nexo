<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Http\Controllers;

use App\Modules\Catalogue\Contracts\ProductImageUrls;
use App\Modules\Engagement\Application\CustomerStoreFollows;
use App\Modules\Engagement\Application\FollowedStoreFeed;
use App\Modules\Engagement\Application\StoreFollowAccessDenied;
use App\Modules\Engagement\Application\StoreFollowToken;
use App\Modules\Identity\Contracts\UserNotFound;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class FollowedStoreController
{
    public function __construct(private ProductImageUrls $images, private CustomerStoreFollows $follows, private FollowedStoreFeed $feed) {}

    public function index(Request $request): Response|RedirectResponse
    {
        return $this->asCustomer($request, function (int $customerId) use ($request): Response {
            $feed = $this->feed->forCustomer($customerId);
            $locale = app()->getLocale();

            return Inertia::render('Storefront/FollowedStores', [
                'stores' => array_map(static fn (array $store): array => [
                    'name' => $store['name'],
                    'href' => $store['slug'] === null ? null : route($locale.'.storefront.store', ['slug' => $store['slug']]),
                    'token' => StoreFollowToken::encode($customerId, $store['id']),
                ], $feed['stores']),
                'productImages' => $this->images->forProducts(array_column($feed['products'], 'public_id')),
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

            $id = StoreFollowToken::decode($customerId, $token);
            abort_if($id === null, 404);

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
            $return = $request->isMethod('GET') || $request->isMethod('HEAD') ? ['account' => 'following'] : [];

            return redirect()->route(app()->getLocale().'.login', $return);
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
