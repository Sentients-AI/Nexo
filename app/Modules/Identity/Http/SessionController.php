<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Modules\Identity\Domain\User;
use App\Shared\Localization\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class SessionController
{
    public function create(Request $request): Response|RedirectResponse
    {
        if (Auth::check()) {
            return $this->home();
        }

        return Inertia::render('Storefront/SignIn', [
            'loginAction' => route(app()->getLocale().'.login.store', $this->returnParameters($request), absolute: false),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->home();
        }

        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ], [
            'email.*' => 'storefront.session.emailError',
            'password.*' => 'storefront.session.passwordError',
        ]);

        $email = Str::lower(Str::transliterate($credentials['email']));
        $key = 'login:'.hash('sha256', $email.'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->refuse($request, 'storefront.session.throttled');
        }

        // Staff must complete the separate two-factor sign-in flow.
        RateLimiter::hit($key, 60);
        if (! Auth::attempt([...$credentials, 'platform_role' => null])) {
            return $this->refuse($request, 'storefront.session.invalid');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $customer = $request->user();
        $preferred = $customer instanceof User ? $customer->preferred_locale : null;
        $locale = Locale::tryFrom($preferred ?? '') ?? Locale::fromCode(app()->getLocale());

        $return = $this->returnParameters($request);
        if (isset($return['product'])) {
            return redirect()->route($locale->value.'.storefront.product', ['publicId' => $return['product']]);
        }
        if (isset($return['store'])) {
            return redirect()->route($locale->value.'.storefront.store', ['slug' => $return['store']]);
        }

        return redirect()->route($locale->value.'.storefront.home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->home();
    }

    /** @return array{product?: string, store?: string} */
    private function returnParameters(Request $request): array
    {
        $product = $request->query('product');
        $store = $request->query('store');
        if ($store === null && is_string($product) && preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/', $product) === 1) {
            return ['product' => $product];
        }
        if ($product === null && is_string($store) && strlen($store) <= 255
            && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $store) === 1) {
            return ['store' => $store];
        }

        return [];
    }

    private function refuse(Request $request, string $message): RedirectResponse
    {
        return redirect()->route(app()->getLocale().'.login', $this->returnParameters($request))->withErrors(['email' => $message]);
    }

    private function home(): RedirectResponse
    {
        return redirect()->route(app()->getLocale().'.storefront.home');
    }
}
