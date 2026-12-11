<?php

declare(strict_types=1);

namespace App\Modules\Identity\Filament;

use App\Modules\Identity\Application\StaffAuthenticator;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;

final readonly class StaffLogin
{
    public function __construct(private StaffAuthenticator $authenticator) {}

    public function show(): Response
    {
        return response()->view('staff.login')->header('Cache-Control', 'no-store');
    }

    public function start(Request $request): RedirectResponse
    {
        $session = $request->session();
        $session->forget('staff.pending');
        if (RateLimiter::hit('staff:login:'.$request->ip(), 60) > 5) {
            return $this->refuse();
        }

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ]);

        $guard = Auth::guard('staff');
        if (! $guard instanceof SessionGuard || ! $guard->validate($data)) {
            return $this->refuse();
        }

        $user = $guard->getLastAttempted();
        if (! $user instanceof StaffUser || ! $this->authenticator->eligible($user)) {
            return $this->refuse();
        }

        $session->regenerate(true);
        $session->put('staff.pending', [
            'id' => $user->getKey(),
            'fingerprint' => $this->authenticator->fingerprint($user),
            'expires' => now()->addMinutes(5)->timestamp,
            'enrollment' => $this->authenticator->enrollment($user->getKey()),
        ]);

        return redirect('/admin/challenge');
    }

    public function challenge(Request $request): Response|RedirectResponse
    {
        $pending = $request->session()->get('staff.pending');
        if (! $pending || $pending['expires'] <= now()->timestamp) {
            $request->session()->forget('staff.pending');

            return $this->refuse();
        }

        return response()->view('staff.challenge', [
            'secret' => $pending['enrollment'] ? Crypt::decryptString($pending['enrollment']) : null,
        ])->header('Cache-Control', 'no-store');
    }

    public function complete(Request $request): RedirectResponse
    {
        $session = $request->session();
        $pending = $session->get('staff.pending');
        if (! $pending || $pending['expires'] <= now()->timestamp
            || RateLimiter::hit('staff:otp:'.$pending['id'], 60) > 5) {
            $session->forget('staff.pending');

            return $this->refuse();
        }

        $code = $request->input('code');
        if (! is_string($code) || ! preg_match('/^[0-9]{6}$/D', $code)
            || ! $this->authenticator->confirm($pending['id'], $pending['fingerprint'], $pending['enrollment'], $code)) {
            return redirect('/admin/challenge')->withErrors(['code' => 'Enter a new code from your authenticator.']);
        }

        $session->invalidate();
        $session->regenerateToken();
        Auth::guard('staff')->loginUsingId($pending['id']);
        $session->put('staff.proof', $pending['fingerprint']);
        $session->put('staff.active', now()->timestamp);

        return redirect('/admin');
    }

    private function refuse(): RedirectResponse
    {
        return redirect('/admin/login')->withErrors(['email' => 'Unable to sign in. Please try again.']);
    }
}
