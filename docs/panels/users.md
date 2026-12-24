# Users and signing in

[All documentation](../README.md)

## Who may enter

**Do this before your site goes live.** Your users table may have customers in it, and they shouldn't be in your admin panel. So Duo lets nobody in until your user model says who may:

```php
namespace App\Models;

use Duo\Panels\Contracts\DuoUser;
use Duo\Panels\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements DuoUser
{
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->is_admin,
            default => true,
        };
    }
}
```

Without it, everyone with an account gets in **only** on a developer's own computer, where `APP_ENV` is `local`. Everywhere else they see "You can't open this page", and your log says why.

Duo asks on every request. Someone whose access ends is out at their next click.

## Make a user

```bash
php artisan make:duo-user
```

It asks for a name, an email address and a password. For a script there are `--name`, `--email` and `--password`, but a password in a command stays in the history of your terminal.

## The screens

Each is there once you ask for it:

```php
$panel
    ->login()
    ->registration()
    ->passwordReset()
    ->emailVerification()
    ->emailChangeVerification()
    ->profile();
```

| Method | |
|---|---|
| `login()` | Sign in and out, "keep me signed in". Without it, people go to the route called `login` in your app |
| `registration()` | Anyone can make an account. `canAccessPanel()` still decides whether it opens the panel |
| `passwordReset()` | "Forgot your password?" with a link by email |
| `emailVerification()` | People open a link in an email before they can use the panel. Your user model has to implement Laravel's `MustVerifyEmail` |
| `emailChangeVerification()` | A new email address counts once its owner has opened a link |
| `profile()` | "Your profile" in the account menu |

Those that send email need a [mail service](https://laravel.com/docs/mail) on a live site.

### What Duo takes care of

- After five wrong passwords in a minute, that address has to wait. So does a computer that tries many addresses.
- Someone who guesses can't find out who has an account. A wrong password, an unknown address and an account without access get the same answer, and so does "Forgot your password?".
- Changing an email address or password needs the current password.
- A new password signs out every other browser.
- When an email address changes, the **old** address gets a message. With `emailChangeVerification()` it has a link that stops the change.
- Rules for passwords are the ones you set with Laravel's `Password::defaults()`.

Signing in with a second step (a code from an app or an email) comes in phase 9 of the [roadmap](../../ROADMAP.md).

## Profile

Name, email address and password. The name and the photo elsewhere in the panel come from the columns `name` and `email`, unless your model says otherwise:

```php
use Duo\Panels\Contracts\HasAvatar;
use Duo\Panels\Contracts\HasName;

class User extends Authenticatable implements DuoUser, HasAvatar, HasName
{
    public function panelName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function panelAvatar(): ?string
    {
        return $this->photo_url;
    }
}
```

Without a photo, people see their initials. They are drawn on the page, so no name goes to another service.

## Change a screen

Extend it, and give your class to the panel:

```php
namespace App\Duo\Admin\Auth;

use Duo\Panels\Auth\SignIn as BaseSignIn;

class SignIn extends BaseSignIn
{
    protected function getTitle(): string
    {
        return 'Welcome back';
    }

    /** Only people who still work here. */
    protected function credentials(): array
    {
        return [...parent::credentials(), 'active' => true];
    }
}
```

```php
$panel->login(\App\Duo\Admin\Auth\SignIn::class);
```

| Screen | Class in `Duo\Panels\Auth` | Worth overriding |
|---|---|---|
| Sign in | `SignIn` | `credentials()` |
| Register | `Register` | `rules()`, `create()` |
| Forgot password | `RequestPasswordReset`, `ResetPassword` | |
| Confirm the address | `VerifyEmail` | |
| Profile | `EditProfile` | `rules()` |

All of them have `getView()` and `getTitle()`. All but the profile, which is a [page](pages.md), also have `getIntro()`: a line below the title. To only add something to a screen, such as a button for another way to sign in, use [`Hook::AccountEnd`](panels.md#your-own-content-in-between).

## Another table of users

If customers and staff are different models, give each panel its own [guard](https://laravel.com/docs/authentication#adding-custom-guards) from `config/auth.php`:

```php
$panel->authGuard('customers')->authPasswordBroker('customers');
```

Being signed in to one panel then says nothing about the other.
