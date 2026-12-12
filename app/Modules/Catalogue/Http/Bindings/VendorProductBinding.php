<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Bindings;

use App\Modules\Catalogue\Application\Queries\VendorProducts;
use App\Modules\Vendors\Contracts\VendorContext;
use stdClass;

final readonly class VendorProductBinding
{
    public function __construct(private VendorProducts $products) {}

    public function bind(string $publicId): stdClass
    {
        $context = request()->attributes->get(VendorContext::class);
        $product = $this->products->find($context instanceof VendorContext ? $context : null, $publicId);
        abort_if($product === null, 404);

        return $product;
    }
}
