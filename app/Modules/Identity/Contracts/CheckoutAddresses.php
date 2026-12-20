<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Application\CustomerAddressBook;
use App\Modules\Identity\Domain\Address;
use App\Modules\Identity\Domain\User;

final readonly class CheckoutAddresses
{
    public function lockCustomer(int $user): void
    {
        abort_unless(User::query()->whereKey($user)->whereNull('platform_role')->whereNotNull('email_verified_at')->lockForUpdate()->first() !== null, 403);
    }

    public function lockAddress(int $user, int $id): void
    {
        abort_unless(Address::query()->where('user_id', $user)->whereKey($id)->lockForUpdate()->first() !== null, 409);
    }

    public function __construct(private CustomerAddressBook $book) {}

    /** @return list<array{id:string,label:string,zone:string}> */
    public function forCustomer(int $user): array
    {
        return $this->book->list($user)->sortByDesc('is_default')->map(static fn (Address $address): array => [
            'id' => (string) $address->id,
            'zone' => $address->zone_code, 'label' => implode(', ', array_filter([$address->recipient_name, $address->line1, $address->line2, $address->postcode, $address->city, $address->state])),
        ])->values()->all();
    }
}
