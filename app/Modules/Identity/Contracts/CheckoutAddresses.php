<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Application\CustomerAddressBook;
use App\Modules\Identity\Domain\Address;

final readonly class CheckoutAddresses
{
    public function __construct(private CustomerAddressBook $book) {}

    /** @return list<array{id:string,label:string}> */
    public function forCustomer(int $user): array
    {
        return $this->book->list($user)->sortByDesc('is_default')->map(static fn (Address $address): array => [
            'id' => (string) $address->id,
            'label' => implode(', ', array_filter([$address->recipient_name, $address->line1, $address->line2, $address->postcode, $address->city, $address->state])),
        ])->values()->all();
    }
}
