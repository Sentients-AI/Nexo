<?php

use App\Modules\Ordering\Application\DemoCheckout;
use App\Modules\Ordering\Application\DemoDelivery;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('demo:expire', function (): void {
    app(DemoCheckout::class)->sweep();
    app(DemoDelivery::class)->sweep();
})->purpose('Release expired demo holds and confirm overdue deliveries');
Schedule::command('demo:expire')->everyMinute()->when(fn (): bool => DemoCheckout::enabled());
