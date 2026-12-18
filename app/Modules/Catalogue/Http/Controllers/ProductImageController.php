<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers;

use App\Modules\Catalogue\Contracts\ProductImageUrls;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProductImageController
{
    public function __invoke(string $publicId, string $photo, ProductImageUrls $images): StreamedResponse
    {
        $url = route('product.photo', compact('publicId', 'photo'), false);
        abort_unless(in_array($url, $images->forProducts([$publicId])[$publicId] ?? [], true), 404);

        return self::stream($photo);
    }

    public static function stream(string $photo): StreamedResponse
    {
        $disk = Storage::disk('product-images');
        abort_unless($disk->exists($photo), 404);

        return $disk->response($photo, 'product.webp', [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
