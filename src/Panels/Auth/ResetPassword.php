<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Panel;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class ResetPassword extends AccountPage
{
    use ForGuests;

    #[Locked]
    public string $token = '';

    #[Locked]
    public string $email = '';

    public string $password = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = request()->string('email')->toString();
    }

    protected function getView(): string
    {
        return 'duo::panels.auth.reset-password';
    }

    protected function getTitle(): string
    {
        return __('duo::panels.new_password_title');
    }

    public function save(): void
    {
        $this->limit('new-password', 'password', perMinute: 10);
        $this->validate(['password' => ['required', 'string', 'max:255', Password::defaults()]], attributes: ['password' => __('duo::panels.password')]);

        $status = Panel::get()->passwordBroker()->reset(
            ['email' => $this->email, 'token' => $this->token, 'password' => $this->password],
            function (Model&Authenticatable $user, string $password): void {
                // A new remember token signs this user out everywhere else.
                $user->forceFill(['password' => Hash::make($password), $user->getRememberTokenName() => Str::random(60)])->save();
                event(new PasswordReset($user));
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw ValidationException::withMessages(['password' => __('duo::panels.link_expired')]);
        }

        session()->flash('duo.snackbar', ['message' => __('duo::panels.password_changed'), 'tone' => 'success']);
        $this->redirect(Panel::get()->getLoginUrl() ?? Panel::get()->getUrl());
    }
}
