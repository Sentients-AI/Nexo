<?php

use App\Modules\Ordering\Application\DemoCheckout;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('demo:expire', function (): void {
    app(DemoCheckout::class)->sweep();
})->purpose('Release expired demo stock holds');
Schedule::command('demo:expire')->everyMinute()->when(fn (): bool => DemoCheckout::enabled());
