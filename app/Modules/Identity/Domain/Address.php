<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Hidden(['default_marker'])]
final class Address extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'state' => MalaysianState::class,
            'is_default' => 'boolean',
        ];
    }
}
