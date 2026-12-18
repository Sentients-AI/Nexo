<?php

namespace App\Providers;

use App\Modules\Catalogue\Http\Bindings\VendorProductBinding;
use App\Modules\Ordering\Contracts\CartSession;
use App\Shared\Localization\Locale;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, static function (Login $event): void {
            if ($event->guard === 'web' && request()->hasSession() && $event->user->getAttribute('platform_role') === null) {
                app(CartSession::class)->signedIn(request(), (int) $event->user->getAuthIdentifier());
            }
        });
        Route::bind('vendorProduct', VendorProductBinding::class);

        // The Arabic face is preloaded only on Arabic pages. Elsewhere its
        // @font-face stays available (unicode-range limits it to Arabic
        // glyphs), so Arabic names inside other locales still use it.
        Vite::usePreloadTagAttributes(
            fn (string $src, string $url): array|false => $src === 'fonts'
                && str_contains($url, 'ibm-plex-sans-arabic')
                && Locale::fromCode(app()->getLocale()) !== Locale::Arabic ? false : [],
        );
    }
}
