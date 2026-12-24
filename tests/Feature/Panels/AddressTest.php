<?php

declare(strict_types=1);

use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Pages\Dashboard;
use Duo\Panels\Panel;
use Duo\Panels\PanelRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Workbench\App\Admin\Pages\Orders;
use Workbench\App\Admin\Pages\Settings\Billing;
use Workbench\App\Staff\Pages\Handover;
use Workbench\App\Staff\Pages\Shifts;
use Workbench\App\Staff\Pages\Today;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

it('gives every page a predictable address and name', function () {
    expect(route('duo.admin.pages.dashboard'))->toBe(url('/admin'))
        ->and(route('duo.admin.pages.orders'))->toBe(url('/admin/orders'))
        ->and(route('duo.admin.pages.settings.billing'))->toBe(url('/admin/settings/billing'))
        ->and(route('duo.staff.pages.shifts'))->toBe(url('/staff/shifts'));
});

it('finds the panel a page is in', function () {
    expect(Orders::getUrl())->toBe(url('/admin/orders'))
        ->and(Billing::getUrl(absolute: false))->toBe('/admin/settings/billing')
        ->and(Shifts::getUrl())->toBe(url('/staff/shifts'));
});

it('keeps panels apart', function () {
    $this->actingAs(user())->get('/admin')->assertOk()->assertSee('Acme Clinic')->assertDontSee('Shifts');
    $this->get('/staff')->assertRedirect('/staff/shifts');
    $this->get('/staff/today')->assertOk()->assertSee('Shifts')->assertDontSee('Acme Clinic');
});

it('sends the bare address to the first page someone may see, when there is no dashboard', function () {
    panel(fn (Panel $panel) => $panel->pages([Shifts::class]));
    $this->actingAs(user())->get('/test')->assertRedirect(url('/test/shifts'));

    // "First" is what comes first in the menu.
    panel(fn (Panel $panel) => $panel->id('sorted')->path('sorted')->pages([Orders::class, Handover::class, Today::class])->navigationGroups(['Shop']));
    $this->get('/sorted')->assertRedirect(url('/sorted/today'));
    panel(fn (Panel $panel) => $panel->id('grouped')->path('grouped')->pages([Orders::class, Handover::class]));
    $this->get('/grouped')->assertRedirect(url('/grouped/handover'));

    panel(fn (Panel $panel) => $panel->id('bare')->path('bare'));
    $this->get('/bare')->assertNotFound();
});

it('can live on domains of its own, and stays on the one being visited', function () {
    panel(fn (Panel $panel) => $panel->path('')->domains(['one.test', 'two.test'])->login()->pages([Dashboard::class, Orders::class]));

    $this->get('http://one.test/')->assertRedirect('http://one.test/login');
    $this->get('http://two.test/orders')->assertRedirect('http://two.test/login');
    expect(route('duo.test.pages.orders'))->toBe('http://one.test/orders')
        ->and(route('duo.test.two.test.pages.orders'))->toBe('http://two.test/orders');

    // The menu of the second domain leads to the second domain.
    $this->actingAs(user())->get('http://two.test/orders')->assertOk()->assertSee('href="http://two.test/orders"', false)->assertDontSee('one.test');
    // Other domains don't have it.
    $this->get('http://three.test/orders')->assertNotFound();
});

it('has other addresses for the account pages if you like', function () {
    panel(fn (Panel $panel) => $panel->login()->passwordReset()->paths(['login' => '/sign-in/', 'password-reset' => 'forgot']));

    $this->get('/test/sign-in')->assertOk()->assertSee('href="'.url('/test/forgot').'"', false);
    $this->get('/test/login')->assertNotFound();

    Panel::make()->paths(['signin' => 'x']);
})->throws(InvalidArgumentException::class, 'There is: login, logout, register');

it('runs your middleware, and lets you add routes', function () {
    $seen = new ArrayObject;
    app()->instance('test.seen', $seen);
    $panel = panel(fn (Panel $panel) => $panel->pages([Dashboard::class])->login()
        ->middleware([CountsVisits::class])
        ->authMiddleware([CountsVisits::class.':signed-in'])
        ->routes(fn () => Route::get('/open', fn () => Panel::current()->getId())->name('open'))
        ->authenticatedRoutes(fn () => Route::get('/closed', fn () => 'closed')->name('closed')));

    $this->get('/test/open')->assertOk()->assertSee('test');
    $this->get('/test/closed')->assertRedirect('/test/login');
    // Laravel asks who someone is before it runs middleware of your own.
    expect((array) $seen)->toBe(['all']);

    $this->actingAs(user())->get('/test/closed')->assertOk()->assertSee('closed');
    expect((array) $seen)->toBe(['all', 'all', 'signed-in'])->and($panel->route('open'))->toBe(url('/test/open'));
});

final class CountsVisits
{
    public function handle(Request $request, Closure $next, string $who = 'all'): mixed
    {
        app('test.seen')->append($who);

        return $next($request);
    }
}

it('has no closures in its own routes, so they can be cached', function () {
    foreach (Route::getRoutes() as $route) {
        if (str_starts_with((string) $route->getName(), 'duo.')) {
            expect($route->getAction('uses'))->toBeString();
            serialize($route->getAction());
        }
    }
});

it('says what is wrong when a panel is described badly', function (Closure $wrong, string $message) {
    expect($wrong)->toThrow(LogicException::class, $message);
})->with([
    'two pages with one address' => [fn () => panel(fn (Panel $panel) => $panel->pages([Dashboard::class, SecondDashboard::class])), 'have the same address'],
    'two panels with one id' => [fn () => panel(fn (Panel $panel) => $panel->id('admin')), 'two panels have the id "admin"'],
    'an id that can\'t be in an address' => [fn () => Panel::make('My panel'), 'can\'t be a panel\'s id'],
    'a panel that isn\'t there' => [fn () => Panel::get('nope'), 'There is: admin, staff.'],
    'no panel at all' => [fn () => (new PanelRegistry)->default(), 'php artisan duo:install'],
]);

final class SecondDashboard extends Dashboard
{
    protected static string $slug = '';
}

it('uses the panel you call default, or else the first', function () {
    expect(Panel::get()->getId())->toBe('admin')->and(Panel::get('staff')->getId())->toBe('staff')->and(Panel::current())->toBeNull();

    $registry = new PanelRegistry;
    $registry->add(fn () => Panel::make('one'));
    $registry->add(fn () => Panel::make('two'));
    expect($registry->default()->getId())->toBe('one');
});

it('goes where you say for the home page', function () {
    $panel = panel(fn (Panel $panel) => $panel->pages([Dashboard::class])->homeUrl(fn () => url('/elsewhere'))->navigationItems([NavigationItem::make('Site')->url('/')]));

    expect($panel->getUrl())->toBe(url('/elsewhere'));
    $this->actingAs(user())->get('/test')->assertSee('<a href="'.url('/elsewhere').'" class="duo-brand">', false);
});
