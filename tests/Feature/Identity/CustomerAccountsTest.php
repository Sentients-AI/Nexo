<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\User;
use App\Modules\Identity\Infrastructure\AccountLink;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Notification::fake();
    $this->mock(UncompromisedVerifier::class)->shouldReceive('verify')->andReturn(true);
});

function accountPassword(string $value = 'test-account-password'): array
{
    return ['password' => $value, 'password_confirmation' => $value];
}

it('registers a non-staff customer and verifies from another browser without signing it in', function (string $prefix) {
    $this->post($prefix.'/register', [
        'name' => 'Aisha',
        'email' => 'aisha@example.test',
        'platform_role' => 'admin',
        'email_verified_at' => now(),
        ...accountPassword(),
    ])->assertRedirect($prefix.'/verify-email');

    $user = User::query()->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->platform_role)->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and(Hash::check('test-account-password', $user->password))->toBeTrue();
    Notification::assertSentToTimes($user, AccountLink::class, 1);
    $notice = Notification::sent($user, AccountLink::class)->first();
    $link = $notice->url;
    $language = $prefix === '' ? 'en' : substr($prefix, 1);
    expect($link)->toStartWith(rtrim(config('app.url'), '/').$prefix.'/verify-email/link?')
        ->and($notice->locale)->toBe($language)
        ->and($notice->toMail($user)->subject)->toBe(__('account.verify', locale: $language));

    $this->post($prefix.'/logout');
    $this->get($link)->assertInertia(fn (Assert $page) => $page->where('state', 'verified'));
    $this->assertGuest();
    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
})->with(['', '/ar', '/ms']);

it('keeps the storefront destination through registration and verification for the same customer', function (string $after, string $destination) {
    $login = '/ms/login?'.$after;
    $register = '/ms/register?'.$after;
    $this->get($login)->assertInertia(fn (Assert $page) => $page
        ->where('registerHref', $register)
        ->where('languageLinks.ar', '/ar/login?'.$after)
        ->where('alternates.ar', url('/ar/login')));
    $this->get($register)->assertInertia(fn (Assert $page) => $page
        ->where('formAction', $register)
        ->where('signInHref', $login)
        ->where('languageLinks.ar', '/ar/register?'.$after)
        ->where('alternates.ar', url('/ar/register')));
    $this->get('/ar/register?'.$after)->assertInertia(fn (Assert $page) => $page
        ->where('formAction', '/ar/register?'.$after)
        ->where('languageLinks.ms', $register));

    $this->post($register, [
        'name' => 'Aisha',
        'email' => 'continue@example.test',
        ...accountPassword(),
    ])->assertRedirect('/ms/verify-email');

    $user = User::query()->sole();
    $this->assertAuthenticatedAs($user);
    $this->get('/ms/verify-email')->assertInertia(fn (Assert $page) => $page
        ->where('state', 'pending')
        ->where('continueHref', $destination));

    $link = Notification::sent($user, AccountLink::class)->first()->url;
    $this->get($link)->assertInertia(fn (Assert $page) => $page
        ->where('state', 'verified')
        ->where('continueHref', $destination));

    $this->post('/ms/logout');
    $this->get($link)->assertInertia(fn (Assert $page) => $page
        ->where('state', 'verified')
        ->where('continueHref', null));
    $this->assertGuest();
})->with([
    ['product=01ARZ3NDEKTSV4RRFFQ69G5FAV', '/ms/products/01ARZ3NDEKTSV4RRFFQ69G5FAV'],
    ['store=books', '/ms/stores/books'],
    ['account=wishlist', '/ms/wishlist'],
]);

it('does not keep a malformed destination during registration', function () {
    $register = '/register?store=https%3A%2F%2Fexample.test';
    $this->get($register)->assertInertia(fn (Assert $page) => $page
        ->where('formAction', '/register')
        ->where('signInHref', '/login')
        ->where('languageLinks', null)
        ->where('alternates.ar', url('/ar/register')));
    $this->post($register, [
        'name' => 'Aisha',
        'email' => 'outside@example.test',
        ...accountPassword(),
    ])->assertRedirect('/verify-email');
    $this->get('/verify-email')->assertInertia(fn (Assert $page) => $page->where('continueHref', null));
});

it('rejects short, unconfirmed and compromised passwords', function () {
    $data = ['name' => 'Test', 'email' => 'test@example.test'];
    $this->post('/register', $data + accountPassword('short'))->assertSessionHasErrors('password');
    $this->post('/register', $data + ['password' => 'long-test-password'])->assertSessionHasErrors('password');
    $this->instance(UncompromisedVerifier::class, Mockery::mock(UncompromisedVerifier::class)
        ->shouldReceive('verify')->once()->andReturn(false)->getMock());
    $this->post('/register', $data + accountPassword())->assertSessionHasErrors('password');
    $this->assertDatabaseCount('users', 0);
    Notification::assertNothingSent();
});

it('rejects tampering, expiry and verification after an address change', function () {
    $user = User::factory()->unverified()->create();
    $url = AccountLink::verification($user)->url;
    $this->get($url.'&extra=1')->assertInertia(fn (Assert $page) => $page->where('state', 'invalid'));
    $user->update(['email' => 'new@example.test']);
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('state', 'invalid'));
    $url = AccountLink::verification($user)->url;
    $this->travel(61)->minutes();
    $this->get($url)->assertInertia(fn (Assert $page) => $page->where('state', 'invalid'));
    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
});

it('limits resends and sends none after verification', function () {
    $this->post('/verify-email')->assertRedirect('/login');
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);
    for ($i = 0; $i < 5; $i++) {
        $this->post('/verify-email')->assertSessionHas('sent', true);
    }
    $this->post('/ar/verify-email')->assertSessionHasErrors('email');
    Notification::assertSentToTimes($user, AccountLink::class, 5);
    $this->travel(61)->seconds();
    $user->markEmailAsVerified();
    $this->post('/verify-email')->assertRedirect('/verify-email');
    Notification::assertSentToTimes($user, AccountLink::class, 5);
});

it('returns the same recovery response for unknown and staff addresses', function () {
    $staff = User::factory()->create(['platform_role' => 'admin']);
    foreach ([$staff->email, 'missing@example.test'] as $email) {
        $this->post('/forgot-password', compact('email'))->assertRedirect('/forgot-password')->assertSessionHas('sent', true);
    }
    Notification::assertNothingSent();
});

it('sends verification and recovery mail in the saved language across storefront locales', function () {
    $user = User::factory()->unverified()->create(['preferred_locale' => 'ar']);

    $this->actingAs($user)->post('/ms/verify-email')->assertRedirect('/ms/verify-email');
    $verification = Notification::sent($user, AccountLink::class)->first();
    $this->post('/ms/logout');
    $this->post('/forgot-password', ['email' => $user->email])->assertRedirect('/forgot-password');
    $recovery = Notification::sent($user, AccountLink::class)->last();

    app()->setLocale('en');
    expect($verification->locale)->toBe('ar')
        ->and($verification->toMail($user)->subject)->toBe(__('account.verify', locale: 'ar'))
        ->and($verification->url)->toStartWith(rtrim(config('app.url'), '/').'/ar/verify-email/link?')
        ->and($recovery->locale)->toBe('ar')
        ->and($recovery->toMail($user)->subject)->toBe(__('account.reset', locale: 'ar'))
        ->and($recovery->url)->toStartWith(rtrim(config('app.url'), '/').'/ar/reset-password?')
        ->and(app()->getLocale())->toBe('en');

    $this->get($verification->url)->assertInertia(fn (Assert $page) => $page->where('state', 'verified')->where('locale', 'ar'));
    $this->get($recovery->url)->assertRedirect('/ar/reset-password');
    $this->assertGuest();
});

it('carries the account destination through a localized recovery email and sign-in', function () {
    $user = User::factory()->create(['preferred_locale' => 'ar']);
    $forgot = '/ms/forgot-password?account=wishlist';
    $login = '/ar/login?account=wishlist';

    $this->get('/ms/login?account=wishlist')->assertInertia(fn (Assert $page) => $page->where('forgotHref', $forgot));
    $this->get($forgot)->assertInertia(fn (Assert $page) => $page
        ->where('formAction', $forgot)
        ->where('languageLinks.ar', '/ar/forgot-password?account=wishlist'));
    $this->post($forgot, ['email' => $user->email])->assertRedirect($forgot)->assertSessionMissing('recoveryReturn');

    $link = Notification::sent($user, AccountLink::class)->first()->url;
    $this->get($link)->assertRedirect('/ar/reset-password');
    $this->get('/ar/reset-password')->assertInertia(fn (Assert $page) => $page->where('mode', 'reset')->where('signInHref', $login));
    $this->post('/ar/reset-password', accountPassword())->assertRedirect($login)->assertSessionMissing('recoveryReturn');
    $this->assertGuest();

    $this->post($login, ['email' => $user->email, 'password' => 'test-account-password'])->assertRedirect('/ar/wishlist');
    $this->assertAuthenticatedAs($user);
});

it('accepts a reset once and rejects a replay', function () {
    $user = User::factory()->create();
    $this->post('/ms/forgot-password', ['email' => $user->email])->assertSessionHas('sent', true);
    $link = Notification::sent($user, AccountLink::class)->first()->url;
    $this->get($link)->assertRedirect('/ms/reset-password');
    $this->get('/ms/reset-password')->assertInertia(fn (Assert $page) => $page->where('mode', 'reset'));
    $this->assertDatabaseCount('password_reset_tokens', 1);
    $this->post('/ms/reset-password', accountPassword())->assertRedirect('/ms/login');
    $this->assertGuest();
    $this->get($link)->assertRedirect('/ms/reset-password');
    $this->get('/ms/reset-password')->assertSessionMissing('recovery')
        ->assertInertia(fn (Assert $page) => $page->where('mode', 'expired'));
    $this->post('/ms/reset-password', accountPassword('second-test-password'))->assertRedirect('/ms/reset-password');
    expect(Hash::check('test-account-password', $user->refresh()->password))->toBeTrue();
    $this->assertDatabaseCount('password_reset_tokens', 0);
});

it('rejects expired tokens and tokens issued before promotion to staff', function (string $change) {
    $user = User::factory()->create();
    $this->post('/forgot-password', ['email' => $user->email]);
    $this->get(Notification::sent($user, AccountLink::class)->first()->url);
    $this->get('/reset-password')->assertInertia(fn (Assert $page) => $page->where('mode', 'reset'));
    if ($change === 'expiry') {
        $this->travel(61)->minutes();
    } else {
        $user->forceFill(['platform_role' => 'support'])->save();
    }
    $this->post('/reset-password', accountPassword())->assertRedirect('/reset-password');
    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
    $link = Notification::sent($user, AccountLink::class)->first()->url;
    $this->get($link)->assertRedirect('/reset-password');
    $this->get('/reset-password')->assertSessionMissing('recovery')
        ->assertInertia(fn (Assert $page) => $page->where('mode', 'expired'));
})->with(['expiry', 'staff']);

it('shows the expired screen for an unreadable password recovery link', function () {
    $this->get('/ar/reset-password?recovery=unreadable')->assertRedirect('/ar/reset-password');
    $this->get('/ar/reset-password')->assertSessionMissing('recovery')
        ->assertInertia(fn (Assert $page) => $page->where('mode', 'expired'));
});

it('clears the verification prompt immediately for the same signed-in account', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->get(AccountLink::verification($user)->url)
        ->assertInertia(fn (Assert $page) => $page->where('state', 'verified')->where('needsVerification', false));
});
