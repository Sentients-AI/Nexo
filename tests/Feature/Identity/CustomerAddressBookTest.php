<?php

declare(strict_types=1);

use App\Modules\Identity\Application\CustomerAddressBook;
use App\Modules\Identity\Domain\AddressDetails;
use App\Modules\Identity\Domain\MalaysianState;
use App\Modules\Identity\Domain\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

function addressBookDetails(MalaysianState $state = MalaysianState::Perlis, string $postcode = '01000'): AddressDetails
{
    return new AddressDetails('Amina Tan', '+60123456789', '10 Jalan Contoh', null, 'Kangar', $postcode, $state);
}

it('persists five-digit postcodes and derives the approved shipping zones', function (MalaysianState $state, string $zone) {
    $customer = User::factory()->create();
    $address = app(CustomerAddressBook::class)->create($customer->id, addressBookDetails($state), false);

    $this->assertDatabaseHas('addresses', [
        'id' => $address->id,
        'user_id' => $customer->id,
        'postcode' => '01000',
        'state' => $state->value,
        'zone_code' => $zone,
    ]);
})->with([
    [MalaysianState::Perlis, 'peninsular'],
    [MalaysianState::Putrajaya, 'peninsular'],
    [MalaysianState::Sabah, 'east_malaysia'],
    [MalaysianState::Sarawak, 'east_malaysia'],
    [MalaysianState::Labuan, 'east_malaysia'],
]);

it('rejects a postcode that is not five digits', function () {
    expect(fn () => addressBookDetails(postcode: '1000'))->toThrow(InvalidArgumentException::class);
});

it('rotates a default atomically and permits an address book with no default', function () {
    $customer = User::factory()->create();
    $book = app(CustomerAddressBook::class);
    $first = $book->create($customer->id, addressBookDetails(), true);
    $second = $book->create($customer->id, addressBookDetails(), true);
    expect($book->list($customer->id)->pluck('id')->all())->toBe([$second->id, $first->id]);
    expect($first->refresh()->is_default)->toBeFalse();

    $book->update($customer->id, $first->id, addressBookDetails(MalaysianState::Sabah), true);
    expect($first->refresh()->zone_code)->toBe('east_malaysia')
        ->and($second->refresh()->is_default)->toBeFalse();

    $book->delete($customer->id, $first->id);
    expect($book->list($customer->id)->pluck('id')->all())->toBe([$second->id])
        ->and($second->refresh()->is_default)->toBeFalse();
});

it('does not let a customer list or mutate another customer address', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $book = app(CustomerAddressBook::class);
    $address = $book->create($owner->id, addressBookDetails(), true);

    expect($book->list($other->id))->toBeEmpty()
        ->and(fn () => $book->update($other->id, $address->id, addressBookDetails(), false))->toThrow(ModelNotFoundException::class)
        ->and(fn () => $book->delete($other->id, $address->id))->toThrow(ModelNotFoundException::class);
    $this->assertDatabaseHas('addresses', ['id' => $address->id, 'user_id' => $owner->id, 'is_default' => true]);
});

it('refuses address book writes for platform staff', function () {
    $staff = User::factory()->create(['platform_role' => 'admin']);
    $book = app(CustomerAddressBook::class);
    expect(fn () => $book->create($staff->id, addressBookDetails(), false))->toThrow(ModelNotFoundException::class);
    $this->assertDatabaseMissing('addresses', ['user_id' => $staff->id]);
});

it('enforces at most one default per user even through raw writes', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $fields = [
        'recipient_name' => 'Amina Tan',
        'phone' => '+60123456789',
        'line1' => '10 Jalan Contoh',
        'city' => 'Kangar',
        'postcode' => '01000',
        'state' => 'perlis',
        'zone_code' => 'peninsular',
    ];

    DB::table('addresses')->insert([
        $fields + ['user_id' => $customer->id, 'is_default' => true],
        $fields + ['user_id' => $customer->id, 'is_default' => false],
        $fields + ['user_id' => $customer->id, 'is_default' => false],
        $fields + ['user_id' => $other->id, 'is_default' => true],
    ]);
    expect(fn () => DB::table('addresses')->insert($fields + ['user_id' => $customer->id, 'is_default' => true]))
        ->toThrow(UniqueConstraintViolationException::class);
});
