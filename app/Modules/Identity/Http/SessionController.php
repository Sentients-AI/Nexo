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
    public function create(): Response|RedirectResponse
    {
        return Auth::check() ? $this->home() : Inertia::render('Storefront/SignIn');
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
            return $this->refuse('storefront.session.throttled');
        }

        // Staff must complete the separate two-factor sign-in flow.
        RateLimiter::hit($key, 60);
        if (! Auth::attempt([...$credentials, 'platform_role' => null])) {
            return $this->refuse('storefront.session.invalid');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $customer = $request->user();
        $preferred = $customer instanceof User ? $customer->preferred_locale : null;
        $locale = Locale::tryFrom($preferred ?? '') ?? Locale::fromCode(app()->getLocale());

        return redirect()->route($locale->value.'.storefront.home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->home();
    }

    private function refuse(string $message): RedirectResponse
    {
        return redirect()->route(app()->getLocale().'.login')->withErrors(['email' => $message]);
    }

    private function home(): RedirectResponse
    {
        return redirect()->route(app()->getLocale().'.storefront.home');
    }
}
