<?php

declare(strict_types=1);

namespace Duo\Panels\Panel;

use Duo\Panels\Auth\EditProfile;
use Duo\Panels\Auth\Register;
use Duo\Panels\Auth\RequestPasswordReset;
use Duo\Panels\Auth\ResetPassword;
use Duo\Panels\Auth\SignIn;
use Duo\Panels\Auth\StopEmailChange;
use Duo\Panels\Auth\VerifyEmail;
use Duo\Panels\Contracts\DuoUser;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Livewire\Component;
use LogicException;

/** Who may enter, and the screens for it. Each one is off until you ask for it, and can be replaced by your own class. */
trait HasAccounts
{
    private string $guard = 'web';

    private ?string $passwordBroker = null;

    /** @var array<string, class-string<Component>> */
    private array $accountPages = [];

    private bool $emailChangeVerification = false;

    /** @param  string  $guard One from config/auth.php */
    public function authGuard(string $guard): self
    {
        $this->guard = $guard;

        return $this;
    }

    /** @param  string  $broker One from the "passwords" in config/auth.php */
    public function authPasswordBroker(string $broker): self
    {
        $this->passwordBroker = $broker;

        return $this;
    }

    /** @param  class-string<Component>|null  $page Null switches it off */
    public function login(?string $page = SignIn::class): self
    {
        return $this->accountPage('login', $page);
    }

    /**
     * Lets anyone make an account. Your canAccessPanel() still decides whether they get in.
     *
     * @param  class-string<Component>|null  $page
     */
    public function registration(?string $page = Register::class): self
    {
        return $this->accountPage('register', $page);
    }

    /**
     * @param  class-string<Component>|null  $request  Asks for the email address
     * @param  class-string<Component>  $reset  Asks for the new password
     */
    public function passwordReset(?string $request = RequestPasswordReset::class, string $reset = ResetPassword::class): self
    {
        return $this->accountPage('password-reset.request', $request)->accountPage('password-reset.reset', $request === null ? null : $reset);
    }

    /**
     * People can only go on once they've opened the link in an email. Your user model must implement MustVerifyEmail.
     *
     * @param  class-string<Component>|null  $page
     */
    public function emailVerification(?string $page = VerifyEmail::class): self
    {
        return $this->accountPage('email-verification.prompt', $page);
    }

    /** A new email address only counts once its owner has opened a link. The old address hears about it and can stop it. */
    public function emailChangeVerification(bool $verify = true): self
    {
        $this->emailChangeVerification = $verify;

        return $this->accountPage('email-change.stop', $verify ? StopEmailChange::class : null);
    }

    /** @param  class-string<EditProfile>|null  $page */
    public function profile(?string $page = EditProfile::class): self
    {
        return $this->accountPage('profile', $page);
    }

    /** @return class-string<Component>|null */
    public function getAccountPage(string $name): ?string
    {
        return $this->accountPages[$name] ?? null;
    }

    /** @return array<string, class-string<Component>> */
    public function getAccountPages(): array
    {
        return $this->accountPages;
    }

    public function hasRegistration(): bool
    {
        return isset($this->accountPages['register']);
    }

    public function hasPasswordReset(): bool
    {
        return isset($this->accountPages['password-reset.request']);
    }

    public function hasEmailVerification(): bool
    {
        return isset($this->accountPages['email-verification.prompt']);
    }

    public function hasEmailChangeVerification(): bool
    {
        return $this->emailChangeVerification;
    }

    public function hasProfile(): bool
    {
        return isset($this->accountPages['profile']);
    }

    /** Null when this panel has no sign-in page and the app has none either. */
    public function getLoginUrl(): ?string
    {
        return match (true) {
            isset($this->accountPages['login']) => $this->route('auth.login'),
            app('router')->has('login') => route('login'),
            default => null,
        };
    }

    public function getGuardName(): string
    {
        return $this->guard;
    }

    public function getPasswordBrokerName(): string
    {
        return $this->passwordBroker ?? (string) config('auth.defaults.passwords');
    }

    public function guard(): SessionGuard
    {
        $guard = Auth::guard($this->guard);

        return $guard instanceof SessionGuard ? $guard : throw new LogicException("Duo: the panel \"{$this->id}\" needs a guard that uses sessions, and \"{$this->guard}\" doesn't.");
    }

    public function passwordBroker(): PasswordBroker
    {
        return Password::broker($this->getPasswordBrokerName());
    }

    /** An empty user of the kind that signs in here. */
    public function newUser(): Model&Authenticatable
    {
        $provider = $this->guard()->getProvider();
        $user = $provider instanceof EloquentUserProvider ? $provider->createModel() : null;

        return $user instanceof Authenticatable ? $user : throw new LogicException("Duo: the guard \"{$this->guard}\" needs an Eloquent model for its users.");
    }

    /** Whether this user may enter. Without your canAccessPanel(), only on a developer's own computer. */
    public function allows(Authenticatable $user): bool
    {
        if ($user instanceof DuoUser) {
            return $user->canAccessPanel($this);
        }

        if (app()->isLocal()) {
            return true;
        }

        Log::warning('Duo refused someone, because '.$user::class.' doesn\'t say who may enter. Implement '.DuoUser::class.' on it. See: php artisan duo:doctor');

        return false;
    }

    /** Where someone wanted to go before they had to sign in, if that is in this panel. */
    public function pullIntendedUrl(): string
    {
        $url = session()->pull('url.intended');

        if (is_string($url) && parse_url($url, PHP_URL_HOST) === request()->getHost() && $this->covers(request()->create($url))) {
            return $url;
        }

        return $this->getUrl();
    }

    /** @param  class-string<Component>|null  $page */
    private function accountPage(string $name, ?string $page): self
    {
        if ($page === null) {
            unset($this->accountPages[$name]);
        } else {
            $this->accountPages[$name] = $page;
        }

        return $this;
    }
}
