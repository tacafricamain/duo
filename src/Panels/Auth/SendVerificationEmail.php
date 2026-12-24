<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Auth\Notifications\VerifyEmail as VerifyEmailMail;
use Duo\Panels\Panel;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Auth\Notifications\VerifyEmail as LaravelsMail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

/**
 * Takes the place of Laravel's listener for new accounts. Its link needs a route called verification.verify,
 * which an app that only uses Duo's screens doesn't have. Outside of a panel nothing changes.
 */
final class SendVerificationEmail extends SendEmailVerificationNotification
{
    public function handle(Registered $event): void
    {
        $panel = Panel::current();

        if ($panel?->hasEmailVerification() && $event->user instanceof MustVerifyEmail && ! $event->user->hasVerifiedEmail()) {
            self::to($event->user, $panel);
        } elseif ($panel === null || Route::has('verification.verify') || LaravelsMail::$createUrlCallback !== null) {
            parent::handle($event);
        }
    }

    public static function to(MustVerifyEmail $user, Panel $panel): void
    {
        $url = URL::temporarySignedRoute($panel->routeName('auth.email-verification.verify'), now()->addMinutes((int) config('auth.verification.expire', 60)), [
            'id' => $user->getKey(), // @phpstan-ignore method.notFound (every user is a model)
            'hash' => hash('sha256', $user->getEmailForVerification()),
        ]);

        Notification::send($user, new VerifyEmailMail($url));
    }
}
