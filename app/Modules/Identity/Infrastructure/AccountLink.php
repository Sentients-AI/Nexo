<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure;

use App\Modules\Identity\Domain\User;
use App\Shared\Localization\Locale;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;

final class AccountLink extends Notification
{
    private function __construct(
        public readonly string $url,
        private readonly string $purpose,
        private readonly Locale $language,
    ) {
        $this->locale($language->value);
    }

    public static function verification(User $user): self
    {
        $language = self::languageFor($user);
        $path = URL::temporarySignedRoute($language->value.'.verify.link', now()->addHour(), [
            'account' => Crypt::encryptString($user->getKey().'|'.$user->email),
        ], absolute: false);

        return new self(self::absoluteUrl($path), 'verify', $language);
    }

    /** @param array{product?: string, store?: string, account?: string} $return */
    public static function recovery(User $user, string $token, array $return = []): self
    {
        $language = self::languageFor($user);
        $path = route($language->value.'.reset', [
            'recovery' => Crypt::encryptString($token.'|'.$user->email),
            ...$return,
        ], false);

        return new self(self::absoluteUrl($path), 'reset', $language);
    }

    private static function languageFor(User $user): Locale
    {
        return Locale::fromCode($user->preferred_locale ?? app()->getLocale());
    }

    private static function absoluteUrl(string $path): string
    {
        // A request Host header must never choose the email destination.
        return rtrim((string) config('app.url'), '/').$path;
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $this->language->value;
        $title = __('account.'.$this->purpose, locale: $locale);

        return (new MailMessage)->subject($title)
            ->greeting(__('account.greeting', locale: $locale))
            ->line(__('account.expires', locale: $locale))
            ->action($title, $this->url)
            ->salutation('Nexo');
    }
}
