<?php

declare(strict_types=1);

namespace App\Modules\Identity\Filament;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class RequireStaffSession implements AuthenticatesRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('staff');
        $user = $guard->user();
        $last = $request->session()->get('staff.active');
        $now = now()->timestamp;

        if (! $user instanceof StaffUser || ! is_int($last) || $now - $last >= 7200
            || ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            if ($user !== null) {
                $guard->logout();
                $request->session()->forget(['staff.proof', 'staff.active']);
                $request->session()->regenerate(true);
            }

            abort_if(Auth::guard('web')->check(), 403);

            return redirect('/admin/login');
        }

        $request->session()->put('staff.active', $now);

        return $next($request);
    }
}
