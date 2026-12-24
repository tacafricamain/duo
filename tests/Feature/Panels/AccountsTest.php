<?php

declare(strict_types=1);

use Duo\Panels\Auth\EditProfile;
use Duo\Panels\Auth\Notifications\ConfirmNewEmail;
use Duo\Panels\Auth\Notifications\EmailIsChanging;
use Duo\Panels\Auth\Notifications\ResetPassword as ResetPasswordMail;
use Duo\Panels\Auth\Notifications\VerifyEmail as VerifyEmailMail;
use Duo\Panels\Auth\Register;
use Duo\Panels\Auth\RequestPasswordReset;
use Duo\Panels\Auth\ResetPassword;
use Duo\Panels\Auth\SignIn;
use Duo\Panels\Auth\StopEmailChange;
use Duo\Panels\Auth\VerifyEmail;
use Duo\Panels\CurrentPanel;
use Duo\Panels\Pages\Dashboard;
use Duo\Panels\Panel;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Workbench\App\Models\User;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    Notification::fake();
    $this->withoutDefer();
    Panel::get('admin')->use();
});

// --- Registration

it('makes an account, asks to verify the address, and only then lets people in', function () {
    $this->get('/admin/register')->assertOk()->assertSee('Sign in instead');

    Livewire::test(Register::class)->set('name', 'Ngozi Okafor')->set('email', ' ngozi@example.com ')->set('password', 'a long password')->call('register')
        ->assertHasNoErrors()->assertRedirect(url('/admin'));

    $user = User::query()->where('email', 'ngozi@example.com')->sole();
    $this->assertAuthenticatedAs($user);
    expect(Hash::check('a long password', $user->password))->toBeTrue()->and($user->hasVerifiedEmail())->toBeFalse();

    $this->get('/admin')->assertRedirect(url('/admin/email-verification'));
    $this->get('/admin/email-verification')->assertOk()->assertSee('Open the link we sent to ngozi@example.com.')->assertSee('Sign out');

    $url = null;
    Notification::assertSentToTimes($user, VerifyEmailMail::class, 1);
    Notification::assertSentTo($user, function (VerifyEmailMail $mail) use (&$url, $user) {
        $url = $mail->toMail($user)->actionUrl;

        return true;
    });

    $this->get($url.'x')->assertForbidden();
    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
    $this->get($url)->assertRedirect(url('/admin'))->assertSessionHas('duo.snackbar');
    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
    $this->get('/admin')->assertOk();
    $this->get('/admin/email-verification')->assertRedirect(url('/admin'));
});

it('checks what is filled in when registering', function () {
    $taken = user();

    Livewire::test(Register::class)->call('register')->assertHasErrors(['name' => 'required', 'email' => 'required', 'password' => 'required']);
    Livewire::test(Register::class)->set('name', 'A')->set('email', $taken->email)->set('password', 'short')->call('register')->assertHasErrors(['email', 'password'])->assertHasNoErrors('name');
    expect(User::query()->count())->toBe(1);
});

it('doesn\'t accept a verification link of someone else', function () {
    $mine = user(['email_verified_at' => null]);
    $theirs = user(['email_verified_at' => null]);
    Livewire::actingAs($theirs)->test(VerifyEmail::class)->call('sendAgain')->assertDispatched('duo-snackbar');
    $url = null;
    Notification::assertSentTo($theirs, function (VerifyEmailMail $mail) use (&$url) {
        $url = $mail->url;

        return true;
    });

    $this->actingAs($mine)->get($url)->assertForbidden();
    expect($mine->refresh()->hasVerifiedEmail())->toBeFalse()->and($theirs->refresh()->hasVerifiedEmail())->toBeFalse();
});

it('doesn\'t send verification emails without end', function () {
    $user = user(['email_verified_at' => null]);
    $page = Livewire::actingAs($user)->test(VerifyEmail::class)->call('sendAgain')->call('sendAgain')->assertHasNoErrors()->call('sendAgain')->assertHasErrors('email')->assertSee('Too many attempts');
    Notification::assertSentToTimes($user, VerifyEmailMail::class, 2);
});

it('leaves Laravel\'s own verification alone elsewhere in the app', function () {
    app(CurrentPanel::class)->panel = null;
    app('router')->get('/verify/{id}/{hash}', fn () => '')->name('verification.verify');
    app('router')->getRoutes()->refreshNameLookups();
    $user = user(['email_verified_at' => null]);

    event(new Registered($user));
    Notification::assertSentTo($user, Illuminate\Auth\Notifications\VerifyEmail::class);
    Notification::assertNotSentTo($user, VerifyEmailMail::class);
});

it('has only the screens you ask for', function () {
    panel(fn (Panel $panel) => $panel->login()->pages([Dashboard::class]));
    $this->get('/test/login')->assertOk()->assertDontSee('Forgot your password?')->assertDontSee('Create account');

    foreach (['register', 'password-reset', 'email-verification', 'email-change/x', 'profile'] as $page) {
        $this->get("/test/{$page}")->assertNotFound();
    }

    $this->actingAs(user(['email_verified_at' => null]))->get('/test')->assertOk()->assertDontSee('Your profile');
});

// --- Forgotten password

it('sends a link for a new password, and says the same when there is no such account', function () {
    Event::fake([PasswordReset::class]);
    $user = user();
    $says = 'If %s has an account, a link to choose a new password is on its way.';

    foreach ([$user->email, 'nobody@example.com'] as $email) {
        Livewire::test(RequestPasswordReset::class)->set('email', $email)->assertSee('Enter your email address')->call('send')->assertHasNoErrors()->assertSee(sprintf($says, $email))->assertDontSee('Enter your email address');
    }

    Notification::assertCount(1);
    $url = null;
    Notification::assertSentTo($user, function (ResetPasswordMail $mail) use (&$url, $user) {
        $url = $mail->toMail($user)->actionUrl;

        return true;
    });
    $this->get($url)->assertOk()->assertSee('Choose a new password')->assertSee($user->email);

    $token = basename((string) parse_url($url, PHP_URL_PATH));
    $page = fn (string $token) => Livewire::withQueryParams(['email' => $user->email])->test(ResetPassword::class, ['token' => $token]);

    $page('wrong')->set('password', 'a new password')->call('save')->assertHasErrors('password')->assertSee('This link has expired');
    $page($token)->set('password', 'short')->call('save')->assertHasErrors('password');
    $page($token)->set('password', 'a new password')->call('save')->assertHasNoErrors()->assertRedirect(url('/admin/login'));

    expect(Hash::check('a new password', $user->refresh()->password))->toBeTrue()->and($user->getRememberToken())->toHaveLength(60);
    Event::assertDispatched(PasswordReset::class);

    // It works once.
    $page($token)->set('password', 'yet another password')->call('save')->assertHasErrors('password');
});

it('doesn\'t send a link to someone who may not enter', function () {
    Livewire::test(RequestPasswordReset::class)->set('email', user(['role' => 'visitor'])->email)->call('send')->assertSee('is on its way');
    Notification::assertNothingSent();
});

it('doesn\'t let the browser change whose password it is', function () {
    Livewire::withQueryParams(['email' => 'a@example.com'])->test(ResetPassword::class, ['token' => 'x'])->set('email', 'b@example.com');
})->throws(CannotUpdateLockedPropertyException::class);

// --- Profile

it('changes your name without more questions', function () {
    $user = user();
    $this->actingAs($user)->get('/admin/profile')->assertOk()->assertSee('Your profile')->assertSee('duo-width-narrow');

    Livewire::test(EditProfile::class)->assertSet('name', 'Ada Example')->assertSet('email', $user->email)
        ->set('name', 'Ada Lovelace')->call('save')->assertHasNoErrors()->assertDispatched('duo-snackbar', message: 'Profile saved');
    expect($user->refresh()->name)->toBe('Ada Lovelace');
    Notification::assertNothingSent();
});

it('needs the current password to change the password, and signs out other browsers but not this one', function () {
    $user = user();
    auth()->login($user);
    $this->get('/admin')->assertOk();
    $page = Livewire::test(EditProfile::class)->set('newPassword', 'a new password');

    $page->call('save')->assertHasErrors('currentPassword')->assertSee('Enter your current password');
    $page->set('currentPassword', 'wrong')->call('save')->assertHasErrors('currentPassword');
    expect(Hash::check('correct horse', $user->refresh()->password))->toBeTrue();

    $page->set('currentPassword', 'correct horse')->call('save')->assertHasNoErrors()->assertSet('newPassword', '')->assertSet('currentPassword', '');
    expect(Hash::check('a new password', $user->refresh()->password))->toBeTrue();

    auth()->forgetGuards();
    $this->get('/admin')->assertOk();
});

it('doesn\'t let someone guess the current password', function () {
    $this->actingAs(user());
    $page = Livewire::test(EditProfile::class)->set('newPassword', 'a new password')->set('currentPassword', 'wrong');

    foreach (range(1, 5) as $attempt) {
        $page->call('save')->assertHasErrors(['currentPassword' => 'current_password']);
    }

    $page->set('currentPassword', 'correct horse')->call('save')->assertSee('Too many attempts');
});

/** @return array{string, string} The links in the two emails */
function changeEmail(User $user, string $to): array
{
    Livewire::actingAs($user)->test(EditProfile::class)->set('email', $to)->set('currentPassword', 'correct horse')->call('save')
        ->assertHasNoErrors()->assertDispatched('duo-snackbar', message: "Open the link we sent to {$to} to finish the change.")->assertSet('email', $user->email);

    $links = [];
    Notification::assertSentTo(new AnonymousNotifiable, ConfirmNewEmail::class, function (ConfirmNewEmail $mail, array $via, AnonymousNotifiable $who) use (&$links, $to) {
        $links[0] = $mail->toMail($who)->actionUrl;

        return $who->routes['mail'] === $to;
    });
    Notification::assertSentTo(new AnonymousNotifiable, EmailIsChanging::class, function (EmailIsChanging $mail, array $via, AnonymousNotifiable $who) use (&$links, $user) {
        $links[1] = $mail->toMail($who)->actionUrl;

        return $who->routes['mail'] === $user->email;
    });

    return $links;
}

it('changes an email address once its owner has opened the link, and tells the old one', function () {
    $user = user();
    [$confirm] = changeEmail($user, 'new@example.com');
    expect($user->refresh()->email)->not->toBe('new@example.com');

    // Someone else's session is no use, and neither is a wrong link.
    $this->flushSession()->actingAs(user())->get($confirm)->assertRedirect()->assertSessionHas('duo.snackbar.tone', 'error');
    $this->flushSession()->actingAs($user)->get($confirm.'x')->assertSessionHas('duo.snackbar.tone', 'error');
    $this->get($confirm)->assertRedirect(url('/admin/profile'))->assertSessionHas('duo.snackbar.tone', 'success');
    expect($user->refresh()->email)->toBe('new@example.com')->and($user->hasVerifiedEmail())->toBeTrue();

    // It works once.
    $this->get($confirm)->assertSessionHas('duo.snackbar.tone', 'error');
});

it('can be stopped from the old address without signing in, but not by a mail program that opens links', function () {
    $user = user();
    [$confirm, $stop] = changeEmail($user, 'new@example.com');
    auth()->logout();
    $this->flushSession()->get($stop)->assertOk()->assertSee('Keep my email address');

    ['account' => $account, 'token' => $token] = app('router')->getRoutes()->match(request()->create($stop))->parameters();
    Livewire::test(StopEmailChange::class, ['account' => $account, 'token' => 'wrong'])->call('stop')->assertSee('This link has expired');
    Livewire::test(StopEmailChange::class, ['account' => $account, 'token' => $token])->call('stop')->assertSee('The change was stopped');

    $this->actingAs($user)->get($confirm)->assertSessionHas('duo.snackbar.tone', 'error');
    expect($user->refresh()->email)->not->toBe('new@example.com');
});

it('doesn\'t give an address to two people, or keep a link for more than an hour', function () {
    $user = user();
    [$confirm] = changeEmail($user, 'new@example.com');
    $other = user(['email' => 'new@example.com']);
    $this->actingAs($user)->get($confirm)->assertSessionHas('duo.snackbar.tone', 'error');
    expect($user->refresh()->email)->not->toBe('new@example.com');

    $other->delete();
    $this->travel(61)->minutes();
    $this->get($confirm)->assertSessionHas('duo.snackbar.tone', 'error');
});

it('changes the address at once without that check, and still tells the old one', function () {
    panel(fn (Panel $panel) => $panel->profile()->emailVerification()->pages([Dashboard::class]))->use();
    $user = user();
    $old = $user->email;

    Livewire::actingAs($user)->test(EditProfile::class)->set('email', 'new@example.com')->set('currentPassword', 'correct horse')->call('save')->assertRedirect(url('/test/email-verification'));

    expect($user->refresh()->email)->toBe('new@example.com')->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmailMail::class);
    Notification::assertSentTo(new AnonymousNotifiable, EmailIsChanging::class, fn (EmailIsChanging $mail, array $via, AnonymousNotifiable $who) => $who->routes['mail'] === $old && $mail->stopUrl === null);
});

it('lets you replace a screen by your own', function () {
    panel(fn (Panel $panel) => $panel->login(OurSignIn::class)->pages([Dashboard::class]));
    $this->get('/test/login')->assertOk()->assertSee('Hello again');
});

final class OurSignIn extends SignIn
{
    protected function getTitle(): string
    {
        return 'Hello again';
    }
}

it('doesn\'t let the browser call what is meant for you', function () {
    Livewire::test(Register::class)->call('create', ['name' => 'x', 'email' => 'x@example.com', 'password' => 'x']);
})->throws(MethodNotFoundException::class);
