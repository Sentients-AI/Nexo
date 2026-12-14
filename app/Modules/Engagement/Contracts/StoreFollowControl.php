<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Contracts;

interface StoreFollowControl
{
    /** Returns an opaque removal token when the customer already follows the approved store. */
    public function removalToken(int $customerId, string $slug): ?string;
}
