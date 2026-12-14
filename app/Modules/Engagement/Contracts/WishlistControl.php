<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Contracts;

interface WishlistControl
{
    /** Whether this customer has saved the product. */
    public function isSaved(int $customerId, string $publicId): bool;
}
