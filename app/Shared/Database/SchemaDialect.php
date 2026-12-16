<?php

declare(strict_types=1);

namespace App\Shared\Database;

use Illuminate\Support\Facades\DB;

final class SchemaDialect
{
    public static function maria(): bool
    {
        return DB::connection()->getDriverName() === 'mariadb';
    }

    public static function exact(): string
    {
        return self::maria() ? 'utf8mb4_nopad_bin' : 'utf8mb4_0900_bin';
    }

    public static function publicIdCheck(): string
    {
        return self::maria()
            ? "BINARY public_id REGEXP '^[0-7][0-9A-HJKMNP-TV-Z]{25}$'"
            : "REGEXP_LIKE(public_id, '^[0-7][0-9A-HJKMNP-TV-Z]{25}$', 'c')";
    }
}
