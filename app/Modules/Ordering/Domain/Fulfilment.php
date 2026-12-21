<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain;

enum Fulfilment: string
{
    case Awaiting = 'awaiting_fulfilment';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function permits(self $next): bool
    {
        return match ($this) {
            self::Awaiting => in_array($next, [self::Processing, self::Cancelled], true),
            self::Processing => in_array($next, [self::Shipped, self::Cancelled], true),
            self::Shipped => $next === self::Delivered,
            self::Delivered, self::Cancelled => false,
        };
    }
}
