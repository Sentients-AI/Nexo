<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain;

enum DemoState: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Paid = 'paid';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
    case Declined = 'declined';
    case Unavailable = 'unavailable';

    public function open(): bool
    {
        return in_array($this, [self::Pending, self::Processing, self::Declined, self::Unavailable], true);
    }

    public function transition(self $next): self
    {
        if (! $this->open() || ($this === self::Processing && ! in_array($next, [self::Expired, self::Cancelled], true))) {
            throw new \LogicException('Closed payment attempt');
        }

        return $next;
    }

    public function vendorStatus(): string
    {
        return $this === self::Paid ? 'awaiting_fulfilment' : ($this->open() ? 'pending_payment' : 'cancelled');
    }
}
