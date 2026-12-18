<?php

declare(strict_types=1);

use App\Modules\Catalogue\Http\Controllers\Vendor\ProductController;
use App\Modules\Vendors\Http\Middleware\RequireVendorContext;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Router;

it('requires vendor context before binding every vendor HTTP route', function (): void {
    $router = app(Router::class);
    $routes = collect($router->getRoutes()->getRoutes())->filter(
        fn ($route): bool => preg_match('~^(?:(?:ar|ms)/)?vendor(?:/|$)~', $route->uri()) === 1,
    );
    $expected = [];
    foreach (['en', 'ar', 'ms'] as $locale) {
        foreach (['index', 'show', 'upload', 'preview', 'remove'] as $action) {
            $expected[] = $locale.'.vendor.products.'.$action;
        }
    }
    expect($routes->map(fn ($route) => $route->getName())->sort()->values()->all())->toBe(collect($expected)->sort()->values()->all())
        ->and($router->getBindingCallback('vendorProduct'))->not->toBeNull();

    foreach ($routes as $route) {
        $middleware = $router->gatherRouteMiddleware($route);
        $context = array_search(RequireVendorContext::class, $middleware, true);
        $bindings = array_search(SubstituteBindings::class, $middleware, true);
        expect($context !== false && $bindings !== false && $context < $bindings)->toBeTrue()
            ->and($route->getControllerClass())->toBe(ProductController::class)
            ->and($route->methods())->toBe(match ($route->getActionMethod()) {
                'upload' => ['POST'],
                'remove' => ['DELETE'],
                default => ['GET', 'HEAD'],
            });
    }
});
