<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Identity\Filament\RequireStaffSession;
use App\Modules\Identity\Filament\StaffDashboard;
use App\Modules\Identity\Filament\StaffLogin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Support\Facades\Route;

final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('admin')->path('admin')
            ->authGuard('staff')
            ->login([StaffLogin::class, 'show'])
            ->routes(function (): void {
                Route::post('login', [StaffLogin::class, 'start'])->name('staff.start');
                Route::get('challenge', [StaffLogin::class, 'challenge'])->name('staff.challenge');
                Route::post('challenge', [StaffLogin::class, 'complete'])->name('staff.complete');
            })
            ->pages([StaffDashboard::class])
            ->middleware(['web', DispatchServingFilamentEvent::class])
            ->authMiddleware([RequireStaffSession::class, Authenticate::class], isPersistent: true);
    }
}
