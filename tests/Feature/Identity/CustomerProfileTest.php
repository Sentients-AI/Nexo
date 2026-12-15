<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\User;
use App\Modules\Identity\Filament\StaffUser;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the signed-in customer only their own editable profile', function (string $prefix, string $locale) {
    $customer = User::factory()->unverified()->create(['name' => 'Amina Tan']);
    $this->actingAs($customer)->get($prefix.'/profile')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Storefront/Profile')
            ->where('profile.name', 'Amina Tan')
            ->where('profile.preferredLocale', $locale)
            ->missing('profile.email')
            ->missing('profile.id'));
})->with([['', 'en'], ['/ms', 'ms'], ['/ar', 'ar']]);

it('updates only the current customer and restores their preferred language on the next sign-in', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create(['name' => 'Other Customer']);
    $this->actingAs($customer)->patch('/profile', [
        'name' => 'Amina Tan',
        'preferred_locale' => 'ar',
        'user_id' => $other->id,
        'email' => 'changed@example.test',
        'platform_role' => 'admin',
    ])->assertRedirect('/ar/profile');

    $this->assertDatabaseHas('users', [
        'id' => $customer->id, 'name' => 'Amina Tan', 'preferred_locale' => 'ar',
        'email' => $customer->email, 'platform_role' => null,
    ]);
    $this->assertDatabaseHas('users', ['id' => $other->id, 'name' => 'Other Customer', 'preferred_locale' => null]);
    $this->get('/ar/profile')->assertInertia(fn (Assert $page) => $page
        ->where('saved', true)
        ->where('direction', 'rtl'));

    $this->post('/ar/logout')->assertRedirect('/ar');
    $this->post('/ms/login', ['email' => $customer->email, 'password' => 'password'])
        ->assertRedirect('/ar');
});

it('requires a valid name and an explicitly supported locale without saving either field on failure', function () {
    $customer = User::factory()->create(['name' => 'Original', 'preferred_locale' => 'ms']);
    $this->actingAs($customer)->from('/ms/profile')->patch('/ms/profile', [
        'name' => str_repeat('a', 256),
        'preferred_locale' => 'fr',
    ])->assertRedirect('/ms/profile')->assertSessionHasErrors(['name', 'preferred_locale']);

    $this->assertDatabaseHas('users', ['id' => $customer->id, 'name' => 'Original', 'preferred_locale' => 'ms']);
});

it('redirects guests to the localized sign-in page before profile validation', function () {
    $this->get('/ms/profile')->assertRedirect('/ms/login?account=profile');
    $this->patch('/ar/profile')->assertRedirect('/ar/login');
});

it('denies staff access through either guard and leaves their profile untouched', function (string $guard) {
    $staff = User::factory()->create(['platform_role' => 'admin', 'name' => 'Staff']);
    $viewer = $guard === 'staff' ? StaffUser::findOrFail($staff->id) : $staff;

    $this->actingAs($viewer, $guard)->get('/profile')->assertForbidden();
    $this->patch('/profile', ['name' => 'Changed', 'preferred_locale' => 'ar'])->assertForbidden();
    $this->assertDatabaseHas('users', ['id' => $staff->id, 'name' => 'Staff', 'preferred_locale' => null]);
})->with(['web', 'staff']);
