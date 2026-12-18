<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers\Vendor;

use App\Modules\Catalogue\Application\Queries\VendorProducts;
use App\Modules\Catalogue\Application\VendorImages;
use App\Modules\Catalogue\Http\Controllers\ProductImageController;
use App\Modules\Vendors\Contracts\VendorContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

final readonly class ProductController
{
    public function __construct(private VendorProducts $products, private VendorImages $images) {}

    public function index(Request $request): Response
    {
        $page = filter_var($request->query('page', 1), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        abort_if($page === false, 404);

        $context = $request->attributes->get(VendorContext::class);
        $products = $this->products->list($context instanceof VendorContext ? $context : null, $page);
        $route = app()->getLocale().'.vendor.products.';

        return Inertia::render('Vendor/Products', [
            'products' => array_map(static fn (stdClass $product): array => [
                'title' => $product->title,
                'status' => $product->status,
                'href' => route($route.'show', ['vendorProduct' => $product->public_id]),
            ], $products->items()),
            'previousHref' => $products->previousPageUrl(),
            'nextHref' => $products->nextPageUrl(),
        ]);
    }

    public function upload(Request $request, stdClass $vendorProduct): RedirectResponse
    {
        $request->validate(['image' => ['required', 'file', 'max:2048', 'mimetypes:image/jpeg,image/png,image/webp']]);
        $file = $request->file('image');
        abort_unless($file instanceof UploadedFile, 422);
        $this->images->add($this->context($request), $vendorProduct->public_id, $file->getPathname());

        return $this->detail($vendorProduct);
    }

    public function preview(Request $request, stdClass $vendorProduct, string $photo): StreamedResponse
    {
        abort_unless(in_array($photo, $this->images->paths($this->context($request), $vendorProduct->public_id), true), 404);

        return ProductImageController::stream($photo);
    }

    public function remove(Request $request, stdClass $vendorProduct, string $photo): RedirectResponse
    {
        $this->images->remove($this->context($request), $vendorProduct->public_id, $photo);

        return $this->detail($vendorProduct);
    }

    private function context(Request $request): VendorContext
    {
        $context = $request->attributes->get(VendorContext::class);
        abort_unless($context instanceof VendorContext, 403);

        return $context;
    }

    private function detail(stdClass $product): RedirectResponse
    {
        return redirect()->route(app()->getLocale().'.vendor.products.show', ['vendorProduct' => $product->public_id]);
    }

    public function show(Request $request, stdClass $vendorProduct): Response
    {
        $upload = route(app()->getLocale().'.vendor.products.upload', ['vendorProduct' => $vendorProduct->public_id]);
        $paths = $this->images->paths($this->context($request), $vendorProduct->public_id);

        return Inertia::render('Vendor/Products', [
            'product' => $vendorProduct,
            'uploadHref' => $vendorProduct->canManageImages ? $upload : null,
            'images' => array_map(static fn (string $path): string => $upload.'/'.$path, $paths),
            'backHref' => route(app()->getLocale().'.vendor.products.index'),
        ]);
    }
}
