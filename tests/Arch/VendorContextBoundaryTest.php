<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

it('keeps the internal vendor roster out of HTTP, Filament and route files', function (): void {
    $root = dirname(__DIR__, 2);
    $files = (new Finder)->files()->name('*.php')->in([$root.'/app', $root.'/routes']);
    $references = [];

    foreach ($files as $file) {
        $path = str_replace('\\', '/', $file->getPathname());
        if (preg_match('~/(?:Http|Filament|routes)/~', substr($path, strlen($root))) !== 1) {
            continue;
        }

        if (preg_match('/\bListVendorMembers\b/i', $file->getContents()) === 1) {
            $references[] = $file->getRelativePathname();
        }
    }

    expect($references)->toBe([]);
});
