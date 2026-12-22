<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain;

enum ReturnState: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Closed = 'closed';

    public function permits(self $next): bool
    {
        return match ($this) {
            self::Requested => in_array($next, [self::Approved, self::Rejected], true),
            self::Approved => $next === self::Closed,
            default => false,
        };
    }
}
