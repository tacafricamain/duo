<?php

declare(strict_types=1);

use Duo\Panels\Auth\SignIn;
use Duo\Panels\Contracts\HasAvatar;
use Duo\Panels\Contracts\HasName;
use Duo\Panels\Density;
use Duo\Panels\Hook;
use Duo\Panels\Http\Middleware\Authenticate;
use Duo\Panels\Http\Middleware\UsePanel;
use Duo\Panels\Pages\Dashboard;
use Duo\Panels\Panel;
use Duo\Schemas\Defaults;
use Duo\Support\Appearance;
use Duo\Support\Asset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\HtmlString;
use Livewire\Livewire;
use Workbench\App\Admin\Pages\Orders;
use Workbench\App\Models\User;
use Workbench\App\Staff\Pages\Today;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

it('has a name, a logo for each theme and an icon', function () {
    panel(fn (Panel $panel) => $panel->brandName('North')->brandLogo('/logo.svg', dark: '/logo-dark.svg', height: '2.5rem')->favicon('/icon.png')->login()->pages([Dashboard::class]));

    foreach (['/test/login' => null, '/test' => user()] as $path => $user) {
        $user && $this->actingAs($user);
        $this->get($path)->assertOk()
            ->assertSee('src="/logo.svg"', false)->assertSee('src="/logo-dark.svg"', false)->assertSee('height: 2.5rem', false)
            ->assertSee('<link rel="icon" href="/icon.png">', false)->assertSee('· North</title>', false);
    }
});

it('has colors, a font and design values of its own, which don\'t reach other panels', function () {
    panel(fn (Panel $panel) => $panel->login()->seed('#146c2e')->font('Inter', '/inter.css')->tokens(['shape-full' => '4px'])->shadows());
    $this->get('/test/login')->assertSee('--duo-shape-full:4px', false)->assertSee('Inter', false)->assertSee('href="/inter.css"', false)->assertSee('data-duo-shadows', false);
    $this->get('/admin/login')->assertDontSee('--duo-shape-full:4px', false)->assertDontSee('Inter', false)->assertDontSee('data-duo-shadows', false);
});

it('doesn\'t let a design value end the style', function (array $tokens) {
    panel(fn (Panel $panel) => $panel->login()->tokens($tokens));
    $this->withoutExceptionHandling()->get('/test/login');
})->with([[['shape-full' => '4px}</style><script>']], [['shape;x' => '4px']]])->throws(InvalidArgumentException::class);

it('can be denser, and can have one theme only', function () {
    panel(fn (Panel $panel) => $panel->login()->density(Density::Compact)->darkMode(false)->defaultTheme('dark'));
    $this->get('/test/login')->assertSee('data-duo-compact', false)->assertSee('data-duo-theme="light"', false)->assertSee('data-duo-forced', false);

    panel(fn (Panel $panel) => $panel->id('light')->path('light')->pages([Dashboard::class])->darkMode(false));
    $this->actingAs(user())->get('/light')->assertSee('data-duo-forced', false)->assertDontSee('data-duo-theme-set', false);

    panel(fn (Panel $panel) => $panel->id('starts')->path('starts')->pages([Dashboard::class])->defaultTheme('dark'));
    $this->get('/starts')->assertSee('data-duo-theme="dark"', false)->assertDontSee('data-duo-forced>', false)->assertSee('data-duo-theme-set', false);
});

it('adds your own styles and scripts', function () {
    panel(fn (Panel $panel) => $panel->login()->assets([Asset::css('/app.css'), Asset::js('/app.js'), Asset::js('/old.js')->classic(), Asset::js('/chart.js')->when('[data-chart]')]));
    $this->get('/test/login')
        ->assertSee('<link rel="stylesheet" href="/app.css"', false)
        ->assertSee('<script type="module" src="/app.js"', false)
        ->assertSee('<script defer src="/old.js"', false)
        ->assertSee('<meta name="duo-script" content="/chart.js" data-when="[data-chart]">', false);
    $this->get('/admin/login')->assertDontSee('/app.css', false);
});

it('has places for your own content, everywhere or on some pages only', function () {
    panel(function (Panel $panel) {
        foreach (Hook::cases() as $hook) {
            $panel->renderHook($hook, fn () => new HtmlString("<i>{$hook->name}</i>"));
        }

        return $panel->pages([Dashboard::class, Orders::class])->login()
            ->renderHook(Hook::ContentStart, fn () => '<b>escaped</b>', only: Orders::class)
            ->renderHook(Hook::AccountEnd, fn () => 'New here?', only: [SignIn::class]);
    });

    $this->get('/test/login')->assertSee('<i>AccountStart</i>', false)->assertSee('<i>AccountEnd</i>', false)->assertSee('New here?')->assertDontSee('escaped');
    $page = $this->actingAs(user())->get('/test')->assertDontSee('escaped')->assertDontSee('<i>AccountStart</i>', false);

    foreach (Hook::cases() as $hook) {
        str_starts_with($hook->name, 'Account') || $page->assertSee("<i>{$hook->name}</i>", false);
    }

    $this->get('/test/orders')->assertSee('<b>escaped</b>')->assertDontSee('<b>escaped</b>', false);
});

it('shows people by the name and picture they choose', function () {
    config(['auth.providers.users.model' => PersonWithPicture::class]);
    $this->actingAs(PersonWithPicture::query()->findOrFail(user()->id))->get('/admin')->assertSee('Countess Ada')->assertSee('src="/ada.jpg"', false);
});

final class PersonWithPicture extends User implements HasAvatar, HasName
{
    protected $table = 'users';

    public function panelName(): string
    {
        return 'Countess Ada';
    }

    public function panelAvatar(): string
    {
        return '/ada.jpg';
    }
}

it('shows errors in its own design', function () {
    $this->actingAs(user())->get('/admin/nothing-here')->assertNotFound()->assertSee('duo-error-page', false)->assertSee('Go to Acme Clinic');
    app()->forgetScopedInstances();
    $this->get('/staff/nothing-here')->assertNotFound()->assertSee('· Staff</title>', false);
    // Elsewhere in the app, and for programs, it stays as it was.
    app()->forgetScopedInstances();
    $this->get('/nothing-here')->assertNotFound()->assertDontSee('<div class="duo-error-page">', false);
    $this->getJson('/admin/nothing-here')->assertNotFound()->assertJsonStructure(['message']);
});

it('shows a failure in its own design, but not while debugging', function () {
    $fails = fn () => throw new RuntimeException('secret detail');
    panel(fn (Panel $panel) => $panel->login()->routes(fn () => app('router')->get('/fails', $fails)));

    config(['app.debug' => false]);
    $this->get('/test/fails')->assertInternalServerError()->assertSee('duo-error-page', false)->assertDontSee('secret detail');
    config(['app.debug' => true]);
    $this->get('/test/fails')->assertInternalServerError()->assertDontSee('<div class="duo-error-page">', false);

    config(['app.debug' => false]);
    panel(fn (Panel $panel) => $panel->id('own')->path('own')->errorPages(false)->routes(fn () => app('router')->get('/fails', $fails)));
    $this->get('/own/fails')->assertInternalServerError()->assertDontSee('<div class="duo-error-page">', false);
});

it('tells the script what to say when a click fails', function () {
    $texts = function (string $path): ?array {
        preg_match('/data-duo-errors="([^"]*)"/', $this->get($path)->getContent(), $found);

        return isset($found[1]) ? json_decode(html_entity_decode($found[1]), true) : null;
    };

    expect($texts('/staff/login'))->toHaveKeys(['419', 'other', 'offline', 'online', 'reload']);
    // While debugging, Livewire shows Laravel's own page. The admin panel of the demo asks for messages anyway.
    config(['app.debug' => true]);
    expect($texts('/staff/login'))->toBeNull()->and($texts('/admin/login'))->toHaveKey('other');

    panel(fn (Panel $panel) => $panel->login()->errorNotifications()->errorNotification(429, 'Slow down')->errorNotification(404, null));
    expect($texts('/test/login'))->toMatchArray(['429' => 'Slow down', '404' => null]);
});

it('forgets the look of a panel when the next request is for something else', function () {
    panel(fn (Panel $panel) => $panel->login()->brandName('North')->density(Density::Compact));
    $this->get('/test/login')->assertSee('data-duo-compact', false);
    app()->forgetScopedInstances();
    expect(Panel::current())->toBeNull()->and(app(Appearance::class)->compact)->toBeFalse();
    $this->get('/admin/login')->assertDontSee('data-duo-compact', false);
});

it('keeps its look on later Livewire requests', function () {
    // Livewire runs the middleware of the page again, with the panel's own in it.
    expect(app('livewire')->getPersistentMiddleware())->toContain(UsePanel::class, Authenticate::class);
    Panel::get('staff')->use();
    Livewire::actingAs(user())->test(Today::class)->assertOk();
});

it('decides for all its forms about unsaved changes and passwords', function () {
    $defaults = fn (): Defaults => app(Defaults::class);
    expect($defaults()->warnsAboutUnsavedChanges)->toBeFalse()->and($defaults()->revealsPasswords)->toBeTrue();

    panel(fn (Panel $panel) => $panel->login()->unsavedChangesAlerts()->revealablePasswords(false));
    $this->get('/test/login')->assertOk()->assertSee('type="password"', false)->assertDontSee('data-duo-reveal', false);
    expect($defaults()->warnsAboutUnsavedChanges)->toBeTrue()->and($defaults()->revealsPasswords)->toBeFalse();
});
