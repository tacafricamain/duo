<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Auth\Notifications\ResetPassword as ResetPasswordMail;
use Duo\Panels\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\Notification;

use function Illuminate\Support\defer;

class RequestPasswordReset extends AccountPage
{
    use ForGuests;

    public string $email = '';

    public bool $sent = false;

    protected function getView(): string
    {
        return 'duo::panels.auth.request-password-reset';
    }

    protected function getTitle(): string
    {
        return __('duo::panels.forgot');
    }

    public function send(): void
    {
        $this->email = trim($this->email);
        $this->validate(['email' => ['required', 'email']], attributes: ['email' => __('duo::panels.email')]);
        $this->limit('password-reset', 'email', perMinute: 5);

        $panel = Panel::get();
        $email = $this->email;

        // Sent after the page has answered. The answer is the same and takes as long whether the address is
        // known or not, so nobody can use this screen to find out who has an account.
        defer(fn () => $panel->passwordBroker()->sendResetLink(['email' => $email], function (CanResetPassword $user, string $token) use ($panel): void {
            if (! $user instanceof Authenticatable || $panel->allows($user)) {
                Notification::send($user, new ResetPasswordMail($token, $panel->route('auth.password-reset.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()])));
            }
        }));

        $this->sent = true;
    }
}
