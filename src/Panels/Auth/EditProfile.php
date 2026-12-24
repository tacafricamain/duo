<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Auth\Notifications\EmailIsChanging;
use Duo\Panels\Pages\Page;
use Duo\Panels\Pages\Width;
use Duo\Panels\Panel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use LogicException;

/** Your own name, email address and password. The last two need the current password. */
class EditProfile extends Page
{
    protected static string $view = 'duo::panels.auth.edit-profile';

    protected static Width $width = Width::Narrow;

    protected static bool $inNavigation = false;

    public string $name = '';

    public string $email = '';

    public string $newPassword = '';

    public string $currentPassword = '';

    public static function getRouteName(): string
    {
        return 'auth.profile';
    }

    protected function getTitle(): string
    {
        return (string) static::setting('title', __('duo::panels.profile'));
    }

    public function mount(): void
    {
        $this->name = (string) $this->user()->getAttribute('name');
        $this->email = (string) $this->user()->getAttribute('email');
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique($this->user()::class, 'email')->ignoreModel($this->user())],
            'newPassword' => ['nullable', 'string', 'max:255', Password::defaults()],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('duo::panels.name'),
            'email' => __('duo::panels.email'),
            'newPassword' => __('duo::panels.new_password'),
            'currentPassword' => __('duo::panels.current_password'),
        ];
    }

    public function save(): void
    {
        $this->email = trim($this->email);
        $data = $this->validate();
        $user = $this->user();
        $newEmail = $data['email'] === $user->getAttribute('email') ? null : $data['email'];
        $newPassword = $this->newPassword === '' ? null : $this->newPassword;

        if ($newEmail !== null || $newPassword !== null) {
            $this->checkCurrentPassword();
        }

        $user->forceFill(['name' => $data['name']]);

        if ($newPassword !== null) {
            $user->forceFill(['password' => Hash::make($newPassword)]);
        }

        $panel = Panel::get();
        $message = __('duo::panels.profile_saved');

        if ($newEmail !== null && $panel->hasEmailChangeVerification()) {
            EmailChange::request($panel, $user, $newEmail);
            $this->email = (string) $user->getAttribute('email');
            $message = __('duo::panels.email_change_sent', ['email' => $newEmail]);
        } elseif ($newEmail !== null) {
            EmailChange::tellOldAddress($user, new EmailIsChanging($newEmail));
            $user->forceFill(['email' => $newEmail, ...$user instanceof MustVerifyEmail ? ['email_verified_at' => null] : []]);
        }

        $user->save();

        if ($newPassword !== null) {
            $this->staySignedIn($user);
        }

        if ($newEmail !== null && $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail() && $panel->hasEmailVerification()) {
            SendVerificationEmail::to($user, $panel);
            $this->redirect($panel->route('auth.email-verification.prompt'));

            return;
        }

        $this->reset('newPassword', 'currentPassword');
        $this->dispatch('duo-snackbar', message: $message, tone: 'success');
    }

    protected function user(): Model&Authenticatable
    {
        $user = Panel::get()->guard()->user();

        return $user instanceof Model ? $user : throw new LogicException('Duo: the profile page needs a user that is an Eloquent model.');
    }

    /** Someone who finds a computer that was left signed in must not be able to take over the account. */
    private function checkCurrentPassword(): void
    {
        $key = 'duo:current-password:'.Panel::get()->getGuardName().':'.$this->user()->getAuthIdentifier();

        if (RateLimiter::hit($key) > 5) {
            throw ValidationException::withMessages(['currentPassword' => __('duo::panels.too_many', ['seconds' => max(1, RateLimiter::availableIn($key))])]);
        }

        $this->validate(
            ['currentPassword' => ['required', 'current_password:'.Panel::get()->getGuardName()]],
            ['currentPassword.required' => __('duo::panels.current_password_needed')],
        );

        RateLimiter::clear($key);
    }

    /** A new password signs out every other browser (see AuthenticateSession), but not this one. */
    private function staySignedIn(Model&Authenticatable $user): void
    {
        $guard = Panel::get()->getGuardName();
        session()->put("password_hash_{$guard}", Panel::get()->guard()->hashPasswordForCookie($user->getAuthPassword()));
        session()->regenerate();
    }
}
