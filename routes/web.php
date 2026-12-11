<?php

use App\Http\Localization\LocalizedRoutes;
use App\Modules\Identity\Http\SessionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Storefront: registered for every locale (/, /ms, /ar) and named
// "{locale}.storefront.*".
LocalizedRoutes::group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/', fn () => Inertia::render('Storefront/Home'))->name('storefront.home');
});
