<?php

declare(strict_types=1);

namespace App\Modules\Identity\Filament;

use Filament\Pages\Dashboard;

final class StaffDashboard extends Dashboard
{
    protected static string $layout = 'components.staff-layout';

    protected string $view = 'staff.dashboard';
}
