<?php

declare(strict_types=1);

// Backport https://github.com/filamentphp/filament/pull/20362 to Actions 5.12.5.
// Remove with the Composer repository override once Filament supports OpenSpout 5.
$file = __DIR__.'/../vendor/filament/actions/src/Exports/Exporter.php';
$original = '38a81efb592c789075a142d2a6ebff9fc523f93e4bcdcbc8bb3a046d828225b6';
$patched = 'eb74d15ba1c914183b1b56e928b074b3ed6c883f0e84a49f14cdc0db0205dd7a';
$source = str_replace("\r\n", "\n", file_get_contents($file));
$hash = hash('sha256', $source);

if ($hash === $patched) {
    return;
}

if ($hash !== $original) {
    throw new RuntimeException('Unexpected Filament exporter. Review the OpenSpout backport before upgrading.');
}

$replacement = <<<'PHP'
if ($style === null) {
            return Row::fromValues($values);
        }

        return Row::fromValuesWithStyles($values, array_fill_keys(array_keys($values), $style));
PHP;

$result = str_replace('return Row::fromValues($values, $style);', $replacement, $source);
if (hash('sha256', $result) !== $patched || file_put_contents($file, $result, LOCK_EX) !== strlen($result)) {
    throw new RuntimeException('Failed to apply the Filament OpenSpout backport.');
}
