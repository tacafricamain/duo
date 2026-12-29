<?php

declare(strict_types=1);

use Duo\Panels\Auth\SignIn;
use Duo\Panels\Contracts\DuoUser;
use Duo\Panels\Pages\Dashboard;
use Duo\Panels\Panel;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Auth\User as PlainUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Livewire\Livewire;
use Workbench\App\Models\User;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(fn () => Panel::get('admin')->use());

function signIn(string $email, string $password = 'correct horse', bool $remember = false): mixed
{
    return Livewire::test(SignIn::class)->set('email', $email)->set('password', $password)->set('remember', $remember)->call('signIn');
}

it('asks people to sign in, and then goes where they wanted to be', function () {
    $user = user();
    $this->get('/admin/orders')->assertRedirect(url('/admin/login'));
    $this->get('/admin/login')->assertOk()->assertSee('to continue to Acme Clinic')->assertSee('Forgot your password?')->assertSee('Create account');

    signIn($user->email)->assertHasNoErrors()->assertRedirect(url('/admin/orders'));
    $this->assertAuthenticatedAs($user);
    $this->get('/admin/login')->assertRedirect(url('/admin'));
});

it('only goes on to addresses within the panel', function (string $intended) {
    session(['url.intended' => $intended]);
    signIn(user()->email)->assertRedirect(url('/admin'));
})->with(['another site' => 'https://elsewhere.test/admin', 'another part of the app' => 'http://localhost:8000/account', 'the start of the same word' => 'http://localhost:8000/administrators']);

it('gives one answer whatever is wrong', function (Closure $email, string $password) {
    $message = 'This email address and password don\'t match an account that can sign in here.';
    signIn($email(), $password)->assertHasErrors('email')->assertSee($message)->assertSet('password', '')->assertNoRedirect();
    $this->assertGuest();
})->with([
    'an unknown address' => [fn () => 'nobody@example.com', 'correct horse'],
    'a wrong password' => [fn () => user()->email, 'wrong'],
    'someone who may not enter' => [fn () => user(['role' => 'visitor'])->email, 'correct horse'],
]);

it('stops after five attempts in a minute', function () {
    Event::fake([Lockout::class]);
    $user = user();

    foreach (range(1, 5) as $attempt) {
        signIn($user->email, 'wrong')->assertSee('don\'t match');
    }

    signIn(mb_strtoupper($user->email), 'correct horse')->assertSee('Too many attempts. Try again in');
    $this->assertGuest();
    Event::assertDispatched(Lockout::class);

    // Someone else isn't bothered by it, and a minute later it works again.
    signIn(user()->email)->assertHasNoErrors();
    auth()->logout();
    $this->travel(61)->seconds();
    signIn($user->email)->assertHasNoErrors();
});

it('starts counting again after signing in', function () {
    $user = user();

    foreach (range(1, 3) as $round) {
        foreach (range(1, 4) as $attempt) {
            signIn($user->email, 'wrong')->assertSee('don\'t match');
        }

        signIn($user->email)->assertHasNoErrors();
        auth()->logout();
    }
});

it('remembers people only when they ask for it', function () {
    $user = user();
    signIn($user->email);
    expect($user->refresh()->getRememberToken())->toBeEmpty();
    auth()->logout();
    signIn($user->email, remember: true);
    expect($user->refresh()->getRememberToken())->toHaveLength(60);
});

it('gets a new session, so that a planted one is worth nothing', function () {
    session()->start();
    $before = session()->getId();
    signIn(user()->email);
    expect(session()->getId())->not->toBe($before);
});

it('signs out, everywhere in this browser', function () {
    $this->actingAs(user())->withSession(['note' => 'private'])->post('/admin/logout')->assertRedirect(url('/admin/login'));
    $this->assertGuest();
    expect(session('note'))->toBeNull();
});

it('refuses someone who is signed in but may not enter, and lets them sign in as someone else', function () {
    $visitor = user(['role' => 'visitor']);
    $this->actingAs($visitor)->withSession(['note' => 'private']);

    // Their own page: a way out, and no link to where they can't go.
    $this->get('/admin')->assertForbidden()->assertSee('Your account doesn\'t have access')->assertSee($visitor->email)->assertSee('action="'.url('/admin/logout').'"', false)->assertDontSee('Go to Acme Clinic');
    $this->get('/admin/login')->assertOk()->assertSee('Signed in as '.$visitor->email);

    $ada = user(['password' => 'another password']);
    signIn($ada->email, 'another password')->assertRedirect(url('/admin'));
    expect(session('note'))->toBeNull();
    $this->get('/admin')->assertOk()->assertSee($ada->email);
});

it('lets nobody in until the user model says who may, except on a developer\'s computer', function () {
    config(['auth.providers.users.model' => ModelWithoutRule::class]);
    Log::spy();
    $user = ModelWithoutRule::query()->findOrFail(user()->id);

    $this->actingAs($user)->get('/admin')->assertForbidden();
    Log::shouldHaveReceived('warning')->withArgs(fn (string $text) => str_contains($text, DuoUser::class));

    app()->detectEnvironment(fn () => 'local');
    $this->get('/admin')->assertOk();
});

final class ModelWithoutRule extends PlainUser
{
    use Notifiable;

    protected $table = 'users';
}

it('signs out other browsers when the password changes', function () {
    $user = user();
    auth()->login($user);
    $this->get('/admin')->assertOk();
    auth()->forgetGuards();
    $this->get('/admin')->assertOk();

    // Changed elsewhere.
    $user->update(['password' => 'something else']);
    auth()->forgetGuards();
    $this->get('/admin')->assertRedirect(url('/admin/login'));
});

it('works with another guard and user model', function () {
    config(['auth.guards.owners' => ['driver' => 'session', 'provider' => 'owners'], 'auth.providers.owners' => ['driver' => 'eloquent', 'model' => Owner::class]]);
    $panel = panel(fn (Panel $panel) => $panel->authGuard('owners')->login()->pages([Dashboard::class]));
    $user = user();

    // Signed in elsewhere in the app doesn't count here.
    $this->actingAs($user)->get('/test')->assertRedirect(url('/test/login'));

    $panel->use();
    signIn($user->email)->assertRedirect(url('/test'));
    expect(auth('owners')->user())->toBeInstanceOf(Owner::class);
    $this->get('/test')->assertOk();
});

final class Owner extends User
{
    protected $table = 'users';
}

it('sends people to the app\'s own sign-in page, or nowhere', function () {
    panel(fn (Panel $panel) => $panel->pages([Dashboard::class]));
    $this->get('/test')->assertForbidden();

    app('router')->get('/our-login', fn () => 'ours')->name('login');
    app('router')->getRoutes()->refreshNameLookups();
    $this->get('/test')->assertRedirect(url('/our-login'));
});

it('answers a program with a status instead of a page', function () {
    $this->getJson('/admin')->assertUnauthorized();
});

it('asks again on every later request of an open page', function () {
    $user = user();
    auth()->login($user);
    $html = $this->get('/admin/orders')->assertOk()->getContent();
    preg_match_all('/wire:snapshot="([^"]*)"/', $html, $snapshots);
    $snapshot = collect($snapshots[1])->map(fn (string $found) => html_entity_decode($found))->first(fn (string $found) => str_contains($found, 'Orders'));
    $path = app('livewire')->getUpdateUri();

    $send = function () use ($snapshot, $path) {
        // What happens between two requests on a real server.
        auth()->forgetGuards();
        app()->forgetScopedInstances();
        app('livewire')->flushState();

        return $this->withHeaders(['X-Livewire' => '1', 'Accept' => 'application/json'])->postJson($path, ['_token' => csrf_token(), 'components' => [['snapshot' => $snapshot, 'updates' => ['title' => 'Order 1003'], 'calls' => [['method' => 'add', 'params' => [], 'path' => '', 'metadata' => []]]]]]);
    };

    $send()->assertOk()->assertSee('Order 1003');

    // They lose their access, but still have the page open.
    $user->update(['role' => 'visitor']);
    $send()->assertForbidden();

    // They sign out elsewhere, or their session ends.
    $user->update(['role' => 'admin']);
    session()->flush();
    expect($send()->status())->toBeIn([302, 401]);
});
