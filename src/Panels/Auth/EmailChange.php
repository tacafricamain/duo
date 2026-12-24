<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Auth\Notifications\ConfirmNewEmail;
use Duo\Panels\Auth\Notifications\EmailIsChanging;
use Duo\Panels\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * A new email address that waits until its owner has opened a link. There is one per user, for an hour: a
 * second request replaces the first, and using or stopping it ends it. Only hashes of the links are kept.
 */
final class EmailChange
{
    public static function request(Panel $panel, Model&Authenticatable $user, string $email): void
    {
        [$confirm, $stop] = [Str::random(48), Str::random(48)];

        Cache::put(self::key($panel, $user->getAuthIdentifier()), [
            'email' => $email,
            'confirm' => hash('sha256', $confirm),
            'stop' => hash('sha256', $stop),
        ], now()->addHour());

        Notification::route('mail', $email)->notify(new ConfirmNewEmail($panel->route('auth.email-change.confirm', ['token' => $confirm])));
        self::tellOldAddress($user, new EmailIsChanging($email, $panel->route('auth.email-change.stop', ['account' => $user->getAuthIdentifier(), 'token' => $stop])));
    }

    /** Whether it worked. It doesn't when the link is old, or when someone else has taken the address since. */
    public static function confirm(Panel $panel, Model&Authenticatable $user, string $token): bool
    {
        $email = self::find($panel, $user->getAuthIdentifier(), 'confirm', $token);

        if ($email === null || $user->newQuery()->where('email', $email)->whereKeyNot($user->getKey())->exists()) {
            return false;
        }

        // Opening the link proves the address, so it doesn't have to be verified again.
        $user->forceFill(['email' => $email, ...$user instanceof MustVerifyEmail ? ['email_verified_at' => now()] : []])->save();
        Cache::forget(self::key($panel, $user->getAuthIdentifier()));

        return true;
    }

    public static function stop(Panel $panel, string|int $id, string $token): bool
    {
        return self::find($panel, $id, 'stop', $token) !== null && Cache::forget(self::key($panel, $id));
    }

    public static function tellOldAddress(Model&Authenticatable $user, EmailIsChanging $message): void
    {
        $old = $user->getOriginal('email');

        if (is_string($old) && $old !== '') {
            Notification::route('mail', $old)->notify($message);
        }
    }

    private static function find(Panel $panel, mixed $id, string $kind, string $token): ?string
    {
        $change = Cache::get(self::key($panel, $id));

        return is_array($change) && hash_equals($change[$kind], hash('sha256', $token)) ? $change['email'] : null;
    }

    private static function key(Panel $panel, mixed $id): string
    {
        return "duo:email-change:{$panel->getGuardName()}:{$id}";
    }
}
