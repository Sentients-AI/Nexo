<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Contracts\PlatformRole;
use App\Modules\Identity\Domain\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

final readonly class StaffAuthenticator
{
    public function __construct(private Google2FA $totp) {}

    public function eligible(User $user): bool
    {
        return PlatformRole::tryFrom((string) $user->getAttribute('platform_role')) !== null;
    }

    // Bind the password step to this principal and invalidate it on a credential or role change.
    public function fingerprint(User $user): string
    {
        return hash_hmac('sha256', implode('|', [
            $user->getKey(), $user->getAttribute('platform_role'), $user->getAuthPassword(),
        ]), (string) config('app.key'));
    }

    public function enrollment(int $id): ?string
    {
        if (DB::table('staff_authenticators')->where('user_id', $id)->exists()) {
            return null;
        }

        return Crypt::encryptString($this->totp->generateSecretKey(32));
    }

    public function confirm(int $id, string $fingerprint, ?string $enrollment, string $code): bool
    {
        return DB::transaction(function () use ($id, $fingerprint, $enrollment, $code): bool {
            // Lock the user even on first enrollment, when there is no factor row to lock.
            $user = User::query()->lockForUpdate()->find($id);
            if (! $user || ! $this->eligible($user) || ! hash_equals($this->fingerprint($user), $fingerprint)) {
                return false;
            }

            $query = DB::table('staff_authenticators')->where('user_id', $id);
            $factor = $query->lockForUpdate()->first();
            if (($factor === null) !== ($enrollment !== null)) {
                return false;
            }

            $encrypted = $factor->encrypted_secret ?? $enrollment;
            $previous = (int) ($factor->last_step ?? 0);
            $step = $this->totp->verifyKeyNewer(Crypt::decryptString($encrypted), $code, $previous, 1, intdiv(now()->timestamp, 30));
            if (! is_int($step) || $step <= $previous) {
                return false;
            }

            if ($factor === null) {
                return $query->insert(['user_id' => $id, 'encrypted_secret' => $encrypted, 'last_step' => $step]);
            }

            return $query->update(['last_step' => $step]) === 1;
        }, 3);
    }
}
