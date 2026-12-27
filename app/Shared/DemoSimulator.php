<?php

declare(strict_types=1);

namespace App\Shared;

use Illuminate\Support\Facades\DB;

final class DemoSimulator
{
    public static function enabled(): bool
    {
        return config('cart.simulator') === true && ((app()->environment('demo') && DB::getDefaultConnection() === 'mariadb') || (app()->runningUnitTests() && DB::getDefaultConnection() === 'mysql'));
    }
}
