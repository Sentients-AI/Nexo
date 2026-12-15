<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Domain\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

final class CustomerAccounts
{
    public function register(string $name, string $email, string $password): User
    {
        return User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
    }

    public function updateProfile(int $id, string $name, string $preferredLocale): bool
    {
        return DB::transaction(function () use ($id, $name, $preferredLocale): bool {
            $customer = User::query()->whereNull('platform_role')->lockForUpdate()->find($id);
            if ($customer === null) {
                return false;
            }

            $customer->name = $name;
            $customer->preferred_locale = $preferredLocale;

            return $customer->save();
        });
    }

    public function verify(int $id, string $email): bool
    {
        return DB::transaction(function () use ($id, $email): bool {
            $user = User::query()->whereNull('platform_role')->lockForUpdate()->find($id);
            if ($user === null || $user->email !== $email) {
                return false;
            }

            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
                event(new Verified($user));
            }

            return true;
        });
    }

    public function canResetPassword(string $email, string $token): bool
    {
        $user = User::query()->where('email', $email)->whereNull('platform_role')->first();

        return $user !== null && $user->email === $email && Password::tokenExists($user, $token);
    }

    public function reset(string $email, string $token, string $password): bool
    {
        return DB::transaction(function () use ($email, $token, $password): bool {
            // Serialize validation and consumption of the same reset token.
            $user = User::query()->where('email', $email)->whereNull('platform_role')->lockForUpdate()->first();
            if ($user === null || $user->email !== $email) {
                return false;
            }

            $result = Password::reset([
                'email' => $email,
                'platform_role' => null,
                'token' => $token,
                'password' => $password,
            ], function (User $account, string $newPassword): void {
                $account->password = $newPassword;
                $account->setRememberToken(Str::random(60));
                $account->save();
                event(new PasswordReset($account));
            });

            return $result === Password::PASSWORD_RESET;
        });
    }
}
