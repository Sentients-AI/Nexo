<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\User;
use Inertia\Testing\AssertableInertia as Assert;

it('signs in and out in the selected language, rotating session state', function (string $prefix) {
    $user = User::factory()->create();
    $this->get($prefix.'/login')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/SignIn')->where('signedIn', false));
    $before = session()->getId();

    $this->post($prefix.'/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($prefix ?: '/');
    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($before);
    $this->get($prefix ?: '/')->assertInertia(fn (Assert $page) => $page
        ->where('signedIn', true)->missing('user'));
    $this->get($prefix.'/login')->assertRedirect($prefix ?: '/');

    $token = session()->token();
    $this->withSession(['private' => 'remove'])->post($prefix.'/logout')
        ->assertRedirect($prefix ?: '/')->assertSessionMissing('private');
    $this->assertGuest();
    expect(session()->token())->not->toBe($token);
})->with(['', '/ms', '/ar']);

it('returns to the selected storefront page in the saved language after sign-in', function (string $query, string $target) {
    $user = User::factory()->create(['preferred_locale' => 'ar']);
    $login = '/ms/login?'.$query;
    $this->get($login)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/SignIn')->where('loginAction', $login));

    $this->post($login, ['email' => $user->email, 'password' => 'wrong'])
        ->assertRedirect($login)->assertSessionHasErrors('email');
    $this->post($login, ['email' => $user->email, 'password' => 'password'])->assertRedirect($target);
    $this->assertAuthenticatedAs($user);
})->with([
    ['product=01ARZ3NDEKTSV4RRFFQ69G5FAV', '/ar/products/01ARZ3NDEKTSV4RRFFQ69G5FAV'],
    ['store=books-and-more', '/ar/stores/books-and-more'],
]);

it('ignores malformed or ambiguous storefront destinations', function (string $query) {
    $user = User::factory()->create();
    $login = '/ms/login?'.$query;

    $this->get($login)->assertInertia(fn (Assert $page) => $page->where('loginAction', '/ms/login'));
    $this->post($login, ['email' => $user->email, 'password' => 'password'])->assertRedirect('/ms');
    $this->assertAuthenticatedAs($user);
})->with([
    'external URL' => 'store=https%3A%2F%2Fexample.test',
    'array' => 'store%5B%5D=books',
    'unrecognized ID' => 'product=not-an-id',
    'both selectors' => 'store=books&product=01ARZ3NDEKTSV4RRFFQ69G5FAV',
]);

it('rejects wrong credentials, unknown users and staff with one response', function () {
    $staff = User::factory()->create(['platform_role' => 'admin']);
    $customer = User::factory()->create();
    foreach ([[$staff->email, 'password'], [$customer->email, 'wrong'], ['missing@example.test', 'password']] as [$email, $password]) {
        $this->post('/login', compact('email', 'password'))
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'storefront.session.invalid'])
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }
});

it('rejects malformed credentials and keeps passwords out of flashed input', function () {
    $this->from('/ms/login')->post('/ms/login', ['email' => ['bad'], 'password' => 'secret'])
        ->assertRedirect('/ms/login')->assertSessionHasErrors('email')->assertSessionMissing('_old_input.password');
    $this->assertGuest();
});

it('shares five failed attempts across locale and case variants and allows recovery after a minute', function () {
    $user = User::factory()->create(['email' => 'member@example.test']);
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => 'MEMBER@example.test', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'storefront.session.invalid']);
    }

    $credentials = ['email' => $user->email, 'password' => 'password'];
    $this->post('/ar/login', $credentials)->assertRedirect('/ar/login')
        ->assertSessionHasErrors(['email' => 'storefront.session.throttled']);
    $this->assertGuest();
    $this->travel(61)->seconds();
    $this->post('/login', $credentials)->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
});

it('keeps an existing session when a second account is submitted', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $this->actingAs($first)->post('/login', ['email' => $second->email, 'password' => 'password'])
        ->assertRedirect('/');
    $this->assertAuthenticatedAs($first);
});
