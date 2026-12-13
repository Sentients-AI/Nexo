<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http;

use App\Modules\Identity\Domain\User;
use Illuminate\Http\Request;

final class CustomerSession
{
    public static function user(Request $request): ?User
    {
        $user = $request->user('web');
        abort_if($request->user('staff') !== null || ($user instanceof User && $user->platform_role !== null), 403);

        return $user instanceof User ? $user : null;
    }
}
