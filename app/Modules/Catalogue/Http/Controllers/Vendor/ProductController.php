<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers\Vendor;

use App\Modules\Catalogue\Application\Queries\VendorProducts;
use App\Modules\Vendors\Contracts\VendorContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use stdClass;

final readonly class ProductController
{
    public function __construct(private VendorProducts $products) {}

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

    public function show(stdClass $vendorProduct): Response
    {
        return Inertia::render('Vendor/Products', [
            'product' => $vendorProduct,
            'backHref' => route(app()->getLocale().'.vendor.products.index'),
        ]);
    }
}
