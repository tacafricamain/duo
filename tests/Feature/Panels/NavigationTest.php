<?php

declare(strict_types=1);

use Duo\Panels\Navigation\Builder;
use Duo\Panels\Navigation\Link;
use Duo\Panels\Navigation\LinkGroup;
use Duo\Panels\Navigation\NavigationGroup;
use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Navigation\Sidebar;
use Duo\Panels\Pages\Dashboard;
use Duo\Panels\Panel;
use Duo\Support\Symbol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Workbench\App\Admin\Pages\Orders;
use Workbench\App\Admin\Pages\ReturnedOrders;
use Workbench\App\Admin\Pages\Settings;
use Workbench\App\Staff\Pages\Shifts;
use Workbench\App\Staff\Pages\Today;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

/** @param list<LinkGroup> $groups */
function outline(array $groups): array
{
    $link = fn (Link $link): string => ($link->active ? '*' : '').$link->label.($link->children === [] ? '' : ' > '.implode(', ', array_map(fn (Link $child): string => ($child->active ? '*' : '').$child->label, $link->children)));

    return array_map(fn (LinkGroup $group): array => [$group->label, array_map($link, $group->links)], $groups);
}

it('lists the pages someone may see, in groups', function () {
    $page = $this->actingAs(user())->get('/admin')->assertOk();
    expect(menu($page))->toBe(['*Dashboard', 'Doctors', 'Patients', 'Programs', 'New doctor', 'Orders', 'Clients', 'Visits', 'Settings', 'Gallery'])
        ->and($page->getContent())->toContain('>Shop</p>')->toContain('Below the menu')->not->toContain('Only for the owner');

    expect(menu($this->flushSession()->actingAs(user(['role' => 'owner']))->get('/admin')))->toBe(['*Dashboard', 'Secret', 'Doctors', 'Patients', 'Programs', 'New doctor', 'Orders', 'Clients', 'Visits', 'Settings', 'Gallery']);
});

it('marks where you are, and only there', function (string $path, array $menu) {
    expect(menu($this->actingAs(user())->get($path)->assertOk()))->toBe($menu);
})->with([
    'a page' => ['/admin/orders', ['Dashboard', 'Doctors', 'Patients', 'Programs', 'New doctor', '*Orders', 'Returned orders', 'Clients', 'Visits', 'Settings', 'Gallery']],
    'a page below another' => ['/admin/orders/returned', ['Dashboard', 'Doctors', 'Patients', 'Programs', 'New doctor', 'Orders', '*Returned orders', 'Clients', 'Visits', 'Settings', 'Gallery']],
    'a page of a cluster' => ['/admin/settings/billing', ['Dashboard', 'Doctors', 'Patients', 'Programs', 'New doctor', 'Orders', 'Clients', 'Visits', '*Settings', 'Gallery']],
    'a page that isn\'t in the menu' => ['/admin/profile', ['Dashboard', 'Doctors', 'Patients', 'Programs', 'New doctor', 'Orders', 'Clients', 'Visits', 'Settings', 'Gallery']],
]);

it('sorts, groups and nests', function () {
    $menu = (new Builder)
        ->groups(['Second', NavigationGroup::make('First')->collapsed()])
        ->items([
            NavigationItem::make('Unlisted group')->group('Third'),
            NavigationItem::make('B')->sort(2),
            NavigationItem::make('A')->sort(1),
            NavigationItem::make('Child')->group('First')->parent('Parent'),
            NavigationItem::make('Parent')->group('First'),
            NavigationItem::make('Lost child')->group('First')->parent('Nobody'),
            NavigationItem::make('Hidden')->visible(fn () => false),
            NavigationItem::make('Alone')->group('Second')->activeWhen(fn () => true),
        ])->build();

    expect(outline($menu))->toBe([
        [null, ['A', 'B']],
        ['Second', ['*Alone']],
        ['First', ['Parent > Child', 'Lost child']],
        ['Third', ['Unlisted group']],
    ])->and($menu[2]->collapsible)->toBeTrue()->and($menu[2]->collapsed)->toBeTrue()->and($menu[1]->collapsible)->toBeFalse();
});

it('fits addresses with care', function (string $here, ?string $marked) {
    app()->instance('request', Request::create(url($here)));
    $links = Builder::links(array_map(fn (string $url) => NavigationItem::make($url)->url($url), ['/shop', '/shop/orders', '/shopping', '/shop/orders?open=1', 'https://elsewhere.test/news', '#']));
    $active = array_values(array_map(fn (Link $link) => $link->url, array_filter($links, fn (Link $link) => $link->active)));

    expect($active[0] ?? null)->toBe($marked);
})->with([['/shop', '/shop'], ['/shop/orders/5', '/shop/orders'], ['/shop/clients', '/shop'], ['/shopping', '/shopping'], ['/news', null], ['/', null]]);

it('can be replaced altogether, or left out', function () {
    $this->actingAs(user());

    panel(fn (Panel $panel) => $panel->pages([Dashboard::class, Orders::class])->navigation(fn (Builder $menu) => $menu
        ->items([Dashboard::class])
        ->group('Work', [Orders::class, NavigationItem::make('Site')->url('/')->badge(fn () => 3, 'success')])));
    $page = $this->get('/test')->assertOk()->assertSee('duo-tone-success')->assertSee('>Work</p>', false);
    expect(menu($page))->toBe(['*Dashboard', 'Orders', 'Site']);

    panel(fn (Panel $panel) => $panel->id('plain')->path('plain')->pages([Dashboard::class])->navigation(false)->userMenu(false)->themeSwitcher(false));
    $this->get('/plain')->assertOk()->assertDontSee('class="duo-nav"', false)->assertDontSee('duo-account')->assertDontSee('data-duo-nav-toggle', false);
});

it('can be in the top bar', function () {
    $this->actingAs(user());
    $this->get('/staff/today')->assertSee('class="duo-top-nav"', false)->assertSee('duo-has-top-nav')->assertSee('<a href="'.url('/staff/today').'" class="duo-top-link"  aria-current="page"', false);

    panel(fn (Panel $panel) => $panel->topNavigation()->navigationGroups(['Week'])->pages([Dashboard::class])->navigationItems([NavigationItem::make('Monday')->url('/test')->group('Week')]));
    // The dashboard fits just as well, so both are marked.
    $this->get('/test')->assertSee('class="duo-top-link is-open"', false)->assertSee('role="menuitem"', false);
});

it('has groups that fold', function () {
    $this->actingAs(user())->get('/admin')->assertSee('aria-expanded="true" aria-controls="duo-nav-more-list"', false)->assertSee('localStorage.getItem(b.id)', false);

    panel(fn (Panel $panel) => $panel->collapsibleNavigationGroups()
        ->navigationGroups([NavigationGroup::make('Folded')->collapsed(), NavigationGroup::make('Here')->collapsed(), NavigationGroup::make('Fixed')->collapsible(false)])
        ->pages([Dashboard::class])
        ->navigationItems([
            NavigationItem::make('A')->url('/a')->group('Folded'),
            NavigationItem::make('B')->url('/b')->group('Here')->activeWhen(fn () => true),
            NavigationItem::make('C')->url('/c')->group('Fixed'),
            NavigationItem::make('D')->url('/d')->group('Other'),
        ]));

    $this->get('/test')
        ->assertSee('aria-expanded="false" aria-controls="duo-nav-folded-list"', false)
        ->assertSee('aria-expanded="true" aria-controls="duo-nav-here-list"', false)
        ->assertSee('<p class="duo-nav-label" id="duo-nav-fixed">', false)
        ->assertSee('aria-expanded="true" aria-controls="duo-nav-other-list"', false);
});

it('shows a bar at the bottom of a phone, and your links in the account menu', function () {
    $this->actingAs(user())->get('/admin/orders')
        ->assertSee('<a href="'.url('/admin/orders').'"  aria-current="page"  class="duo-bottom-item">', false)
        ->assertSeeInOrder(['role="menu"', 'Your profile', 'Gallery', 'Sign out'], false)
        ->assertSee('Ada Example');
});

it('tells the script how pages follow each other and what the menu button does', function () {
    $this->actingAs(user());
    $this->get('/admin')->assertSee('data-duo-spa="/admin"', false)->assertSee('data-duo-sidebar="rail"', false)->assertDontSee('data-duo-spa-except', false);
    $this->get('/staff/today')->assertSee('data-duo-sidebar="hidden"', false);

    panel(fn (Panel $panel) => $panel->pages([Dashboard::class])->sidebar(Sidebar::Fixed)->spaUrlExceptions(['/test/files/*', url('/test/old')]));
    $this->get('/test')->assertSee('data-duo-sidebar="fixed"', false)->assertSee('data-duo-spa-except="[&quot;\/test\/files\/*&quot;,&quot;\/test\/old&quot;]"', false);

    panel(fn (Panel $panel) => $panel->id('slow')->path('slow')->pages([Dashboard::class])->spa(false)->navigationItems([NavigationItem::make('Away')->url('/x', newTab: true)->reload()]));
    $this->get('/slow')->assertDontSee('data-duo-spa', false)->assertSee('target="_blank" data-duo-reload', false);
});

it('keeps pages with something in their address out of the menu', function () {
    $needs = new class extends Today
    {
        protected static string $slug = 'shifts/{shift}';
    };
    $may = new class extends Today
    {
        protected static string $slug = 'reports/{year?}';
    };

    expect($needs::isInNavigation())->toBeFalse()->and($may::isInNavigation())->toBeTrue()
        ->and($needs::getRouteName())->toBe('pages.shifts')
        ->and(Shifts::getNavigationItems())->toHaveCount(1)
        ->and(ReturnedOrders::getNavigationParent())->toBe('Orders')
        ->and(Settings::getNavigationIcon())->toBe(Symbol::Settings);
});
