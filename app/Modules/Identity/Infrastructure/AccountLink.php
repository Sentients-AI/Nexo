<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure;

use App\Modules\Identity\Domain\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;

final class AccountLink extends Notification
{
    private function __construct(public readonly string $url, private readonly string $purpose) {}

    public static function verification(User $user): self
    {
        $path = URL::temporarySignedRoute(app()->getLocale().'.verify.link', now()->addHour(), [
            'account' => Crypt::encryptString($user->getKey().'|'.$user->email),
        ], absolute: false);

        return new self(self::absoluteUrl($path), 'verify');
    }

    public static function recovery(User $user, string $token): self
    {
        $path = route(app()->getLocale().'.reset', [
            'recovery' => Crypt::encryptString($token.'|'.$user->email),
        ], false);

        return new self(self::absoluteUrl($path), 'reset');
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
        $title = __('account.'.$this->purpose);

        return (new MailMessage)->subject($title)
            ->greeting(__('account.greeting'))
            ->line(__('account.expires'))
            ->action($title, $this->url)
            ->salutation('Nexo');
    }
}
