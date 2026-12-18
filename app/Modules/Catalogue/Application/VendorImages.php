<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Application;

use App\Modules\Catalogue\Infrastructure\ProductImageEncoder;
use App\Modules\Vendors\Contracts\VendorContext;
use App\Modules\Vendors\Contracts\VendorProductManagement;
use App\Modules\Vendors\Contracts\VendorProductReadAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

final readonly class VendorImages
{
    public function __construct(private VendorProductReadAccess $read, private VendorProductManagement $manage, private ProductImageEncoder $encoder) {}

    /** @return list<string> */
    public function paths(VendorContext $context, string $publicId): array
    {
        return DB::transaction(function () use ($context, $publicId): array {
            $id = $this->product($context, $publicId, false);

            return DB::table('product_images')->where('product_id', $id)->where('vendor_id', $context->vendorId)
                ->orderBy('position')->sharedLock()->pluck('path')->values()->all();
        });
    }

    public function add(VendorContext $context, string $publicId, string $file): void
    {
        $image = $this->encoder->encode($file);
        $path = bin2hex(random_bytes(20)).'.webp';
        $disk = Storage::disk('product-images');
        try {
            DB::transaction(function () use ($context, $publicId, $image, $path, $disk): void {
                $id = $this->product($context, $publicId, true);
                $count = DB::table('product_images')->where('product_id', $id)->where('vendor_id', $context->vendorId)->lockForUpdate()->count();
                if ($count >= 6) {
                    throw ValidationException::withMessages(['image' => 'limit']);
                }
                $disk->put($path, $image['bytes']);
                DB::table('product_images')->insert([
                    'product_id' => $id, 'vendor_id' => $context->vendorId, 'path' => $path,
                    'position' => $count + 1, 'width' => $image['width'], 'height' => $image['height'],
                ]);
            });
        } catch (Throwable $error) {
            $disk->delete($path);
            throw $error;
        }
    }

    public function remove(VendorContext $context, string $publicId, string $path): void
    {
        DB::transaction(function () use ($context, $publicId, $path): void {
            $id = $this->product($context, $publicId, true);
            $images = DB::table('product_images')->where('product_id', $id)->where('vendor_id', $context->vendorId);
            $position = (clone $images)->where('path', $path)->lockForUpdate()->value('position');
            abort_if($position === null, 404);
            (clone $images)->where('path', $path)->delete();
            $images->where('position', '>', $position)->orderBy('position')->decrement('position');
            DB::afterCommit(static fn () => Storage::disk('product-images')->delete($path));
        });
    }

    private function product(VendorContext $context, string $publicId, bool $write): int
    {
        if (! $this->read->allows($context)) {
            throw new AuthorizationException;
        }
        $product = DB::table('products')->where('vendor_id', $context->vendorId)->where('public_id', $publicId)
            ->lock($write)->first(['id', 'status', 'blocked_at']);
        abort_if($product === null, 404);
        if ($write && ($product->blocked_at !== null || ! $this->manage->allowsManagement($context, $product->status === 'draft'))) {
            throw new AuthorizationException;
        }

        return $product->id;
    }
}
