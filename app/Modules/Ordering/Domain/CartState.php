<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain;

enum CartState: string
{
    case Active = 'active';
    case Converted = 'converted';

    public function convert(): self
    {
        return match ($this) {
            self::Active => self::Converted,default => throw new \LogicException('Inactive cart')
        };
    }
    case Merged = 'merged';

    public function merge(): self
    {
        return match ($this) {
            self::Active => self::Merged,
            default => throw new \LogicException('Cart already merged'),
        };
    }
}
