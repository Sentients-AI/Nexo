<?php

declare(strict_types=1);

use App\Modules\Catalogue\Http\Controllers\Vendor\ProductController;
use App\Modules\Inventory\Http\StockController;
use App\Modules\Ordering\Http\VendorOrdersController;
use App\Modules\Shipping\Http\ShippingController;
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
        $expected[$locale.'.vendor.stock.show'] = [StockController::class, 'show', ['GET', 'HEAD']];
        $expected[$locale.'.vendor.stock.threshold'] = [StockController::class, 'threshold', ['POST']];
        $expected[$locale.'.vendor.stock.adjust'] = [StockController::class, 'adjust', ['POST']];
        $expected[$locale.'.vendor.shipping.show'] = [ShippingController::class, 'show', ['GET', 'HEAD']];
        $expected[$locale.'.vendor.shipping.update'] = [ShippingController::class, 'update', ['POST']];
        $expected[$locale.'.vendor.dashboard'] = [VendorOrdersController::class, '__invoke', ['GET', 'HEAD']];
        $expected[$locale.'.vendor.orders.transition'] = [VendorOrdersController::class, 'transition', ['POST']];
        $expected[$locale.'.vendor.orders.returns'] = [VendorOrdersController::class, 'handleReturn', ['POST']];
        $expected[$locale.'.vendor.orders.index'] = [VendorOrdersController::class, '__invoke', ['GET', 'HEAD']];
        foreach (['index', 'show', 'upload', 'preview', 'remove'] as $action) {
            $expected[$locale.'.vendor.products.'.$action] = [ProductController::class, $action, match ($action) {
                'upload' => ['POST'],
                'remove' => ['DELETE'],
                default => ['GET', 'HEAD'],
            }];
        }
    }
    expect($routes->map(fn ($route) => $route->getName())->sort()->values()->all())->toBe(collect($expected)->keys()->sort()->values()->all())
        ->and($router->getBindingCallback('vendorProduct'))->not->toBeNull();

    foreach ($routes as $route) {
        $middleware = $router->gatherRouteMiddleware($route);
        $context = array_search(RequireVendorContext::class, $middleware, true);
        $bindings = array_search(SubstituteBindings::class, $middleware, true);
        [$controller, $action, $methods] = $expected[$route->getName()];
        expect($context !== false && $bindings !== false && $context < $bindings)->toBeTrue()
            ->and($route->getControllerClass())->toBe($controller)
            ->and($route->getAction('uses'))->toBe($controller.'@'.$action)
            ->and($route->methods())->toBe($methods);
    }
});
