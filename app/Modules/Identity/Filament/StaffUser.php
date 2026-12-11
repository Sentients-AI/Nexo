<?php

declare(strict_types=1);

namespace App\Modules\Identity\Filament;

use App\Modules\Identity\Application\StaffAuthenticator;
use App\Modules\Identity\Domain\User;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

// Same Identity account, panel-only adapter. Domain stays independent of Filament.
final class StaffUser extends User implements FilamentUser
{
    protected $table = 'users';

    public function canAccessPanel(Panel $panel): bool
    {
        $authenticator = app(StaffAuthenticator::class);

        return $panel->getId() === 'admin'
            && $authenticator->eligible($this)
            && hash_equals($authenticator->fingerprint($this), (string) session('staff.proof'));
    }
}
