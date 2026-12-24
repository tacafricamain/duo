<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class SignIn extends AccountPage
{
    use ForGuests;

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    protected function getView(): string
    {
        return 'duo::panels.auth.sign-in';
    }

    protected function getTitle(): string
    {
        return __('duo::panels.sign_in');
    }

    protected function getIntro(): ?string
    {
        return __('duo::panels.sign_in_intro', ['panel' => Panel::get()->getBrandName()]);
    }

    public function signIn(): void
    {
        $this->email = trim($this->email);
        $this->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']], attributes: ['email' => __('duo::panels.email'), 'password' => __('duo::panels.password')]);

        $this->limit('sign-in-all', 'email', perMinute: 60);
        $attempts = $this->limit('sign-in', 'email', perMinute: 5, who: $this->email);
        $panel = Panel::get();
        $before = $panel->guard()->id();

        if (! $panel->guard()->attemptWhen($this->credentials(), fn (Authenticatable $user): bool => $panel->allows($user), $this->remember)) {
            $this->reset('password');

            // The same answer whether the address is unknown, the password is wrong or access is refused.
            throw ValidationException::withMessages(['email' => __('duo::panels.sign_in_failed')]);
        }

        RateLimiter::clear($attempts);
        $this->enter($before, $this->remember);
    }

    /** @return array<string, mixed> Add a condition here, such as 'active' => true */
    protected function credentials(): array
    {
        return ['email' => $this->email, 'password' => $this->password];
    }
}
