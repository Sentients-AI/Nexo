<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Domain\Address;
use App\Modules\Identity\Domain\AddressDetails;
use App\Modules\Identity\Domain\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class CustomerAddressBook
{
    /** @return Collection<int, Address> */
    public function list(int $customerId): Collection
    {
        return $this->addresses($customerId)
            ->whereIn('user_id', User::query()->whereNull('platform_role')->select('id'))
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
    }

    public function create(int $customerId, AddressDetails $details, bool $isDefault): Address
    {
        return $this->forUpdate($customerId, function () use ($customerId, $details, $isDefault): Address {
            $address = new Address;
            $address->user_id = $customerId;

            return $this->save($customerId, $address, $details, $isDefault);
        });
    }

    public function update(int $customerId, int $addressId, AddressDetails $details, bool $isDefault): Address
    {
        return $this->forUpdate($customerId, function () use ($customerId, $addressId, $details, $isDefault): Address {
            $address = $this->addresses($customerId)->findOrFail($addressId);

            return $this->save($customerId, $address, $details, $isDefault);
        });
    }

    public function delete(int $customerId, int $addressId): void
    {
        $this->forUpdate($customerId, fn (): ?bool => $this->addresses($customerId)->findOrFail($addressId)->delete());
    }

    private function save(int $customerId, Address $address, AddressDetails $details, bool $isDefault): Address
    {
        if ($isDefault && ! $address->is_default) {
            $this->addresses($customerId)->where('is_default', true)->update(['is_default' => false]);
        }

        $address->recipient_name = $details->recipientName;
        $address->phone = $details->phone;
        $address->line1 = $details->line1;
        $address->line2 = $details->line2;
        $address->city = $details->city;
        $address->postcode = $details->postcode;
        $address->state = $details->state->value;
        $address->zone_code = $details->state->zoneCode();
        $address->is_default = $isDefault;
        $address->saveOrFail();

        return $address;
    }

    /** @return Builder<Address> */
    private function addresses(int $customerId): Builder
    {
        return Address::query()->where('user_id', $customerId);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    private function forUpdate(int $customerId, Closure $operation): mixed
    {
        return DB::transaction(function () use ($customerId, $operation) {
            User::query()->whereNull('platform_role')->lockForUpdate()->findOrFail($customerId);

            return $operation();
        });
    }
}
