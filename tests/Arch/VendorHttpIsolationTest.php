<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

it('requires every vendor controller to have route and HTTP isolation coverage', function (): void {
    $root = dirname(__DIR__, 2);
    $controllers = (new Finder)->files()->name('*.php')->in($root.'/app/Modules')
        ->path('~Http/Controllers/Vendor/~');

    // A new vendor controller needs its actions included in route coverage
    // and its HTTP denials proven against the guarded MySQL database.
    expect(array_map(fn ($file) => $file->getFilename(), iterator_to_array($controllers, false)))->toBe(['ProductController.php'])
        ->and(is_file($root.'/tests/Feature/Catalogue/VendorHttpRouteCoverageTest.php'))->toBeTrue()
        ->and(is_file($root.'/tests/Feature/Catalogue/VendorProductIsolationTest.php'))->toBeTrue();
});
