<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Contracts;

use Illuminate\Support\Facades\DB;

final class CheckoutVendor
{
    public function lock(int $vendor): void
    {
        abort_unless(DB::table('vendors')->where('id', $vendor)->lockForUpdate()->value('status') === 'approved', 409);
    }
}
