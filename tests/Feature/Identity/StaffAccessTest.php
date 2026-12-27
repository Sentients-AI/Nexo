<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\User;
use App\Modules\Identity\Filament\StaffUser;
use App\Modules\Vendors\Domain\Vendor;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

function staffPassword(User $user): array
{
    return ['email' => $user->email, 'password' => 'password'];
}

function staffCode(string $secret): string
{
    return (new Google2FA)->oathTotp($secret, intdiv(now()->timestamp, 30));
}

function staffEnrollment(User $user): string
{
    test()->post('/admin/login', staffPassword($user))->assertRedirect('/admin/challenge');
    test()->assertGuest('staff');
    $challenge = test()->get('/admin/challenge')->assertOk()->assertSee('Set up your authenticator');
    expect($challenge->headers->get('Cache-Control'))->toContain('no-store');

    $secret = $challenge->viewData('secret');
    $challenge->assertSee($secret)
        ->assertSee((new PragmaRX\Google2FAQRCode\Google2FA)->getQRCodeInline('Nexo', 'Staff', $secret));

    return $secret;
}

it('requires confirmed enrollment before dashboard access and signs out', function (string $role) {
    $user = User::factory()->create(['platform_role' => $role]);
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/login')->assertOk()->assertSee('Staff sign in');
    $secret = staffEnrollment($user);
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->post('/admin/challenge', ['code' => 'invalid'])->assertSessionHasErrors('code');
    $this->assertDatabaseCount('staff_authenticators', 0);
    $this->post('/admin/challenge', ['code' => staffCode($secret)])->assertRedirect('/admin');
    $this->assertAuthenticatedAs(StaffUser::findOrFail($user->id), 'staff');
    $this->assertGuest('web');
    $encrypted = DB::table('staff_authenticators')->sole()->encrypted_secret;
    expect($encrypted)->not->toContain($secret)->and(Crypt::decryptString($encrypted))->toBe($secret);
    $this->get('/admin')->assertOk()->assertSee('Staff dashboard')->assertSee(ucfirst($role))->assertDontSee($secret);
    $this->post('/admin/logout')->assertRedirect('/admin/login');
    $this->assertGuest('staff');
    $this->get('/admin')->assertRedirect('/admin/login');
})->with(['admin', 'operations', 'finance', 'support']);

it('rejects customer and vendor accounts on the panel and at password entry', function (bool $vendor) {
    $user = User::factory()->create();
    if ($vendor) {
        DB::table('vendor_members')->insert([
            'vendor_id' => Vendor::factory()->create()->id, 'user_id' => $user->id,
            'role' => 'owner', 'status' => 'active',
        ]);
    }
    $this->actingAs($user, 'web')->get('/admin')->assertForbidden();
    $this->post('/admin/login', staffPassword($user))->assertSessionHasErrors('email');
    $this->get('/admin/challenge')->assertRedirect('/admin/login');
    $this->assertGuest('staff');
})->with([false, true]);

it('does not trust an authenticated guard without the second factor', function () {
    $user = User::factory()->create(['platform_role' => 'admin']);
    $this->actingAs(StaffUser::findOrFail($user->id), 'staff')->get('/admin')->assertRedirect('/admin/login');
    $this->post('/admin/challenge', ['code' => '123456'])->assertRedirect('/admin/login');
});

it('requires a fresh code on subsequent logins and never reissues the setup key', function () {
    $user = User::factory()->create(['platform_role' => 'admin']);
    $secret = staffEnrollment($user);
    $code = staffCode($secret);
    $this->post('/admin/challenge', compact('code'))->assertRedirect('/admin');
    $this->post('/admin/logout');
    $this->post('/admin/login', staffPassword($user))->assertRedirect('/admin/challenge');
    $this->get('/admin/challenge')->assertDontSee($secret)->assertSee('Verify your sign-in')->assertDontSee('data:image/svg+xml');
    $this->post('/admin/challenge', compact('code'))->assertSessionHasErrors('code');
    $this->assertGuest('staff');
    $this->travel(60)->seconds();
    $this->post('/admin/challenge', ['code' => staffCode($secret)])->assertRedirect('/admin');
    $this->get('/admin')->assertOk();
});

it('rejects expired and stale pending challenges', function (string $change) {
    $user = User::factory()->create(['platform_role' => 'admin']);
    $secret = staffEnrollment($user);
    match ($change) {
        'time' => $this->travel(5)->minutes(),
        'role' => $user->forceFill(['platform_role' => null])->save(),
        'password' => $user->update(['password' => 'changed-password']),
    };
    $this->post('/admin/challenge', ['code' => staffCode($secret)]);
    $this->assertGuest('staff');
    $this->assertDatabaseCount('staff_authenticators', 0);
})->with(['time', 'role', 'password']);

it('expires staff sessions after two idle hours or revocation', function (bool $revoke) {
    $user = User::factory()->create(['platform_role' => 'finance']);
    $secret = staffEnrollment($user);
    $this->post('/admin/challenge', ['code' => staffCode($secret)])->assertRedirect('/admin');
    $this->travel(119)->minutes();
    $this->get('/admin')->assertOk();
    if ($revoke) {
        $user->forceFill(['platform_role' => null])->save();
        Auth::forgetGuards();
    } else {
        $this->travel(120)->minutes();
    }
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->assertGuest('staff');
})->with([false, true]);

it('allows only one authenticator per existing user through raw MySQL writes', function (bool $duplicate) {
    $user = User::factory()->create(['platform_role' => 'admin']);
    $row = ['user_id' => $user->id, 'encrypted_secret' => 'fixture', 'last_step' => 1];
    if ($duplicate) {
        DB::table('staff_authenticators')->insert($row);
    } else {
        $row['user_id'] = 0;
    }

    expect(fn () => DB::table('staff_authenticators')->insert($row))->toThrow(QueryException::class, $duplicate ? '1062' : '1452');
})->with([true, false]);

it('rejects a well-formed incorrect code and never registers that factor', function () {
    $user = User::factory()->create(['platform_role' => 'operations']);
    $secret = staffEnrollment($user);
    $step = intdiv(now()->timestamp, 30);
    $valid = array_map(fn (int $i) => (new Google2FA)->oathTotp($secret, $i), range($step - 1, $step + 1));
    $wrong = array_values(array_diff(['000000', '000001', '000002', '000003'], $valid))[0];
    $this->post('/admin/challenge', ['code' => $wrong])->assertSessionHasErrors('code');
    $this->assertGuest('staff');
    $this->assertDatabaseCount('staff_authenticators', 0);
});

it('limits guesses on both steps', function () {
    $user = User::factory()->create(['platform_role' => 'support']);
    for ($i = 0; $i < 5; $i++) {
        $this->post('/admin/login', ['password' => 'wrong'] + staffPassword($user))->assertSessionHasErrors('email');
    }
    $this->post('/admin/login', staffPassword($user))->assertRedirect('/admin/login');
    $this->travel(61)->seconds();
    $secret = staffEnrollment($user);
    for ($i = 0; $i < 5; $i++) {
        $this->post('/admin/challenge', ['code' => 'bad'])->assertSessionHasErrors('code');
    }
    $this->post('/admin/challenge', ['code' => staffCode($secret)])->assertRedirect('/admin/login');
    $this->assertGuest('staff');
});
