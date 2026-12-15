<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\User;
use App\Modules\Identity\Filament\StaffUser;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function addressBookRequest(array $overrides = []): array
{
    return array_replace([
        'recipient_name' => 'Amina Tan',
        'phone' => '+60123456789',
        'line1' => '10 Jalan Contoh',
        'line2' => null,
        'city' => 'Kangar',
        'postcode' => '01000',
        'state' => 'perlis',
        'is_default' => true,
    ], $overrides);
}

it('shows only the current customer addresses and allowed states in every locale', function (string $prefix) {
    $customer = User::factory()->create();
    $other = User::factory()->create();

    $id = DB::table('addresses')->insertGetId(addressBookRequest() + ['user_id' => $customer->id, 'zone_code' => 'peninsular']);
    DB::table('addresses')->insert(addressBookRequest(['recipient_name' => 'Another Customer']) + ['user_id' => $other->id, 'zone_code' => 'peninsular']);

    $this->actingAs($customer)->get($prefix.'/addresses')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Storefront/AddressBook')
            ->has('addresses', 1)
            ->where('addresses.0.id', (string) $id)
            ->where('addresses.0.postcode', '01000')
            ->where('addresses.0.is_default', true)
            ->missing('addresses.0.user_id')
            ->missing('addresses.0.default_marker')
            ->has('states', 16));
})->with(['', '/ms', '/ar']);

it('creates updates and deletes an address via the localized storefront', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $this->actingAs($customer)->post('/ms/addresses', addressBookRequest() + [
        'user_id' => $other->id,
        'zone_code' => 'east_malaysia',
    ])->assertStatus(303)->assertRedirect('/ms/addresses')->assertSessionHas('addressStatus', 'saved');

    $id = DB::table('addresses')->where('user_id', $customer->id)->value('id');
    $this->assertDatabaseHas('addresses', ['id' => $id, 'user_id' => $customer->id, 'zone_code' => 'peninsular', 'is_default' => true]);
    $this->assertDatabaseMissing('addresses', ['user_id' => $other->id]);

    $this->patch('/ar/addresses/'.$id, addressBookRequest(['city' => 'Kota Kinabalu', 'state' => 'sabah', 'is_default' => false]))
        ->assertStatus(303)->assertRedirect('/ar/addresses');
    $this->assertDatabaseHas('addresses', ['id' => $id, 'zone_code' => 'east_malaysia', 'is_default' => false]);

    $this->delete('/ar/addresses/'.$id)
        ->assertStatus(303)->assertRedirect('/ar/addresses')->assertSessionHas('addressStatus', 'deleted');
    $this->assertDatabaseMissing('addresses', ['id' => $id]);
});

it('validates the postcode and state before saving an address', function () {
    $customer = User::factory()->create();
    $this->actingAs($customer)->from('/addresses')->post('/addresses', addressBookRequest(['postcode' => '1000', 'state' => 'invalid']))
        ->assertRedirect('/addresses')->assertSessionHasErrors(['postcode', 'state']);
    $this->assertDatabaseMissing('addresses', ['user_id' => $customer->id]);
});

it('returns 404 for another customer address and out-of-range route IDs', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $id = DB::table('addresses')->insertGetId(addressBookRequest() + ['user_id' => $other->id, 'zone_code' => 'peninsular']);

    $this->actingAs($customer)->patch('/addresses/'.$id, addressBookRequest(['recipient_name' => 'Changed']))->assertNotFound();
    $this->delete('/ms/addresses/'.$id)->assertNotFound();
    $this->delete('/addresses/18446744073709551615')->assertNotFound();
    $this->assertDatabaseHas('addresses', ['id' => $id, 'recipient_name' => 'Amina Tan', 'user_id' => $other->id]);
});

it('requires customer authentication on all address book routes', function () {
    $this->get('/ms/addresses')->assertRedirect('/ms/login?account=addresses');
    $this->post('/ar/addresses')->assertRedirect('/ar/login');
    $this->patch('/ms/addresses/1')->assertRedirect('/ms/login');
    $this->delete('/ar/addresses/1')->assertRedirect('/ar/login');

    $staff = User::factory()->create(['platform_role' => 'admin']);
    $this->actingAs($staff)->get('/addresses')->assertForbidden();
    $this->post('/addresses', addressBookRequest())->assertForbidden();
    $this->actingAs(StaffUser::findOrFail($staff->id), 'staff')->get('/addresses')->assertForbidden();
    $this->delete('/addresses/1')->assertForbidden();
});
