<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Modules\Identity\Application\CustomerAccounts;
use App\Modules\Identity\Domain\User;
use App\Modules\Identity\Infrastructure\AccountLink;
use App\Shared\Localization\Locale;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class AccountController
{
    public function __construct(private readonly CustomerAccounts $accounts) {}

    public function registrationForm(Request $request): Response
    {
        $return = StorefrontReturn::fromRequest($request);

        return Inertia::render('Storefront/AccountForm', [
            'mode' => 'register',
            'formAction' => route(app()->getLocale().'.register.store', $return, absolute: false),
            'signInHref' => route(app()->getLocale().'.login', $return, absolute: false),
            'languageLinks' => StorefrontReturn::languageLinks('register', $return),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->go('storefront.home');
        }

        $this->limit('register', $request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => $this->passwordRules(),
        ]);

        try {
            $user = $this->accounts->register($data['name'], $data['email'], $data['password']);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'duplicate']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $return = StorefrontReturn::fromRequest($request);
        if ($return !== []) {
            $request->session()->put('registrationShoppingReturn', ['customer' => $user->getKey(), ...$return]);
        }
        $user->notify(AccountLink::verification($user));

        return $this->go(($return['account'] ?? null) === 'checkout' ? 'checkout' : 'verify');
    }

    public function notice(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return $this->go('login');
        }

        return Inertia::render('Storefront/Verification', [
            'state' => $user->hasVerifiedEmail() ? 'verified' : 'pending',
            'sent' => $request->session()->get('sent', false),
            'continueHref' => $this->registrationReturn($request, $user),
        ]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return $this->go('login');
        }

        if ($user->hasVerifiedEmail() || $user->getAttribute('platform_role') !== null) {
            return $this->go('verify');
        }

        $this->limit('verify:'.$user->getKey(), $request);
        $user->notify(AccountLink::verification($user));

        return $this->go('verify')->with('sent', true);
    }

    public function verify(Request $request): Response
    {
        $valid = false;
        $continueHref = null;
        $account = $request->query('account');
        if ($request->hasValidRelativeSignature() && is_string($account)) {
            try {
                [$id, $email] = explode('|', Crypt::decryptString($account), 2);
                $valid = $this->accounts->verify((int) $id, $email);
                $viewer = $request->user();
                if ($valid && $viewer instanceof User && $viewer->getKey() === (int) $id) {
                    // The shared Inertia props use the guard's cached instance.
                    $viewer->refresh();
                    $continueHref = $this->registrationReturn($request, $viewer);
                }
            } catch (DecryptException) {
                // A retired key makes an old link unusable.
            }
        }

        return Inertia::render('Storefront/Verification', [
            'state' => $valid ? 'verified' : 'invalid',
            'continueHref' => $continueHref,
        ]);
    }

    private function registrationReturn(Request $request, User $customer): ?string
    {
        $return = $request->session()->get('registrationShoppingReturn');
        if (! is_array($return) || ($return['customer'] ?? null) !== $customer->getKey()) {
            return null;
        }

        $locale = Locale::fromCode(app()->getLocale());

        return StorefrontReturn::path($locale, StorefrontReturn::fromStored($return));
    }

    public function forgot(Request $request): Response
    {
        $return = StorefrontReturn::fromRequest($request);

        return Inertia::render('Storefront/AccountForm', [
            'mode' => 'forgot',
            'sent' => $request->session()->get('sent', false),
            'formAction' => route(app()->getLocale().'.forgot.send', $return, absolute: false),
            'signInHref' => route(app()->getLocale().'.login', $return, absolute: false),
            'languageLinks' => StorefrontReturn::languageLinks('forgot', $return),
        ]);
    }

    public function sendReset(Request $request): RedirectResponse
    {
        $this->limit('forgot', $request);
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        $return = StorefrontReturn::fromRequest($request);
        Password::sendResetLink(['email' => $data['email'], 'platform_role' => null],
            function (User $user, string $token) use ($return): void {
                $user->notify(AccountLink::recovery($user, $token, $return));
            });

        return redirect()->route(app()->getLocale().'.forgot', $return)->with('sent', true);
    }

    public function recovery(Request $request): Response|RedirectResponse
    {
        if ($request->has('recovery')) {
            $request->session()->forget(['recovery', 'recoveryReturn']);
            $link = $request->query('recovery');
            if (is_string($link) && $this->recoveryCredentials($link) !== null) {
                $request->session()->put([
                    'recovery' => $link,
                    'recoveryReturn' => StorefrontReturn::fromRequest($request),
                ]);
            }

            return $this->go('reset');
        }

        $credentials = $this->recoveryCredentials($request->session()->get('recovery'));
        $valid = $credentials !== null && $this->accounts->canResetPassword($credentials['email'], $credentials['token']);
        if (! $valid) {
            $request->session()->forget(['recovery', 'recoveryReturn']);
        }
        $return = StorefrontReturn::fromStored($request->session()->get('recoveryReturn'));

        return Inertia::render('Storefront/AccountForm', [
            'mode' => $valid ? 'reset' : 'expired',
            'signInHref' => route(app()->getLocale().'.login', $return, absolute: false),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->limit('reset', $request);
        $credentials = $this->recoveryCredentials($request->session()->get('recovery'));
        if ($credentials === null) {
            $request->session()->forget(['recovery', 'recoveryReturn']);

            return $this->go('reset');
        }

        $data = $request->validate(['password' => $this->passwordRules()]);
        $changed = $this->accounts->reset($credentials['email'], $credentials['token'], $data['password']);
        $return = StorefrontReturn::fromStored($request->session()->pull('recoveryReturn'));
        $request->session()->forget('recovery');

        return $changed ? redirect()->route(app()->getLocale().'.login', $return) : $this->go('reset');
    }

    /** @return array{token: string, email: string}|null */
    private function recoveryCredentials(mixed $link): ?array
    {
        if (! is_string($link)) {
            return null;
        }

        try {
            $payload = Crypt::decryptString($link);
        } catch (DecryptException) {
            return null;
        }

        if (preg_match('/\A([a-f0-9]{64})\|(.+)\z/', $payload, $matches) !== 1) {
            return null;
        }

        return ['token' => $matches[1], 'email' => $matches[2]];
    }

    /** @return list<string|PasswordRule> */
    private function passwordRules(): array
    {
        return ['bail', 'required', 'string', 'confirmed', 'regex:/^.{1,72}$/sD', PasswordRule::min(12)->uncompromised()];
    }

    private function limit(string $action, Request $request): void
    {
        if (RateLimiter::hit('accounts:'.$action.':'.($request->user()?->getAuthIdentifier() ?? $request->ip()), 60) > 5) {
            throw ValidationException::withMessages(['email' => 'throttled']);
        }
    }

    private function go(string $route): RedirectResponse
    {
        return redirect()->route(app()->getLocale().'.'.$route);
    }
}
