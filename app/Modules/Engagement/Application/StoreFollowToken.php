<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

final class StoreFollowToken
{
    public static function encode(int $customerId, int $vendorId): string
    {
        return Crypt::encryptString(self::prefix($customerId).$vendorId);
    }

    public static function decode(int $customerId, string $token): ?int
    {
        try {
            $value = Crypt::decryptString($token);
        } catch (DecryptException) {
            return null;
        }

        $prefix = self::prefix($customerId);
        if (! str_starts_with($value, $prefix)) {
            return null;
        }

        $id = filter_var(substr($value, strlen($prefix)), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $id;
    }

    private static function prefix(int $customerId): string
    {
        return 'follow:'.$customerId.':';
    }
}
