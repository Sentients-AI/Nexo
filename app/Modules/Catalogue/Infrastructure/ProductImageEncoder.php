<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Infrastructure;

use Illuminate\Validation\ValidationException;

final class ProductImageEncoder
{
    /** @return array{bytes: string, width: int, height: int} */
    public function encode(string $file): array
    {
        $invalid = ValidationException::withMessages(['image' => 'invalid']);
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            throw ValidationException::withMessages(['image' => 'failed']);
        }
        $info = @getimagesize($file);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || min($info[0], $info[1]) < 1 || max($info[0], $info[1]) > 6000 || $info[0] * $info[1] > 8000000) {
            throw $invalid;
        }

        $source = @imagecreatefromstring((string) file_get_contents($file));
        if (! $source) {
            throw $invalid;
        }

        $scale = min(1, 1600 / max($info[0], $info[1]));
        $width = max(1, (int) round($info[0] * $scale));
        $height = max(1, (int) round($info[1] * $scale));
        $target = imagecreatetruecolor($width, $height);
        if (! $target) {
            throw $invalid;
        }
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
        ob_start();
        try {
            $bytes = imagewebp($target, null, 82) ? ob_get_contents() : false;
        } finally {
            ob_end_clean();
        }
        if (! is_string($bytes) || $bytes === '') {
            throw $invalid;
        }

        return ['bytes' => $bytes, 'width' => $width, 'height' => $height];
    }
}
