<?php

/*
 * Development-only routes. bootstrap/app.php loads this file only when
 * APP_ENV=local, so none of these exist in testing, staging, demo or
 * production (they 404 like any unknown URL).
 */

use App\Http\Localization\LocalizedRoutes;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/dev/tokens', fn () => Inertia::render('Dev/Tokens'))->name('dev.tokens');
Route::get('/dev/components', fn () => Inertia::render('Dev/Components'))->name('dev.components');

// Layout previews, in every locale (/dev/layouts/…, /ms/dev/layouts/…,
// /ar/dev/layouts/…) so the language switcher and RTL can be checked.
LocalizedRoutes::group(function () {
    Route::get('dev/layouts/checkout', function () {
        // A bounded set of illustrative quotes. No customer, stock or payment data.
        $quotes = [];
        foreach (range(0, 5) as $books) {
            foreach (range(0, 5) as $mugs) {
                $subtotal = 1800 * $books + 3900 * $mugs;
                foreach (['standard' => 600, 'express' => 1200] as $service => $rate) {
                    $delivery = $rate * ((int) ($books > 0) + (int) ($mugs > 0));
                    $quotes["$books-$mugs-$service"] = ['subtotal' => $subtotal, 'delivery' => $delivery, 'total' => $subtotal + $delivery];
                }
            }
        }

        return Inertia::render('Storefront/CheckoutPreview', ['quotes' => $quotes, 'prices' => [1800, 3900]]);
    })->name('dev.layouts.checkout');
    Route::get('dev/layouts/vendor', fn () => Inertia::render('Vendor/LayoutPreview'))->name('dev.layouts.vendor');
}, redirectEnglishPrefix: false);
