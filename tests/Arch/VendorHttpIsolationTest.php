<?php

declare(strict_types=1);

use App\Modules\Catalogue\Http\Bindings\VendorProductBinding;
use App\Modules\Catalogue\Http\Controllers\Vendor\ProductController;
use App\Modules\Vendors\Http\Middleware\RequireVendorContext;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Router;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

uses(TestCase::class);

it('requires vendor context before binding every vendor HTTP route and records its isolation coverage', function (): void {
    $router = app(Router::class);
    $routes = collect($router->getRoutes()->getRoutes())->filter(
        fn ($route): bool => preg_match('~^(?:(?:ar|ms)/)?vendor(?:/|$)~', $route->uri()) === 1,
    );
    $expected = [];
    foreach (['en', 'ar', 'ms'] as $locale) {
        foreach (['index', 'show'] as $action) {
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
            ->and($route->methods())->toBe(['GET', 'HEAD']);
    }

    $controllers = (new Finder)->files()->name('*.php')->in(base_path('app/Modules'))
        ->path('~Http/Controllers/Vendor/~');
    expect(array_map(fn ($file) => $file->getFilename(), iterator_to_array($controllers, false)))->toBe(['ProductController.php'])
        ->and(is_file(base_path('tests/Feature/Catalogue/VendorProductIsolationTest.php')))->toBeTrue()
        ->and(class_exists(VendorProductBinding::class))->toBeTrue();
});
