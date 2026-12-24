<?php

declare(strict_types=1);

use Duo\Panels\Pages\Cluster;
use Duo\Panels\Pages\Dashboard;
use Duo\Panels\Pages\Page;
use Duo\Panels\Pages\SubNavigationPosition;
use Duo\Panels\Pages\Width;
use Duo\Panels\Panel;
use Duo\Panels\Widgets\Welcome;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;
use Workbench\App\Admin\Pages\Orders;
use Workbench\App\Admin\Pages\Secret;
use Workbench\App\Admin\Pages\Settings;
use Workbench\App\Admin\Pages\Settings\Billing;
use Workbench\App\Admin\Pages\Settings\Company;
use Workbench\App\Admin\Widgets\OpenOrders;
use Workbench\App\Admin\Widgets\OwnerOnly;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

it('is a Livewire component with a title, and can have a property with the name of a setting', function () {
    $this->actingAs(user())->get('/admin/orders')->assertOk()
        ->assertSee('<title>Orders · Acme Clinic</title>', false)->assertSee('<h1>Orders</h1>', false)->assertSee('Order 1001');

    Livewire::test(Orders::class)
        ->call('add')->assertHasErrors('title')
        ->set('title', 'Order 1003')->call('add')->assertHasNoErrors()->assertSee('Order 1003')->assertSet('title', '')
        ->assertSee('Orders');
});

it('refuses a page that someone may not open, also later on', function () {
    $this->actingAs(user())->get('/admin/secret')->assertForbidden();

    $owner = user(['role' => 'owner']);
    $this->flushSession()->actingAs($owner)->get('/admin/secret')->assertOk();
    $page = Livewire::actingAs($owner)->test(Secret::class)->assertOk();

    // Someone takes the role away while the page is open.
    $owner->update(['role' => 'admin']);
    $page->call('$refresh')->assertForbidden();
});

it('doesn\'t let the browser call what is meant for you', function (string $method) {
    Livewire::actingAs(user())->test(Orders::class)->call($method);
})->with(['getTitle', 'getBreadcrumbs', 'getViewData', 'getView', 'canAccess', 'getUrl', 'routes'])->throws(MethodNotFoundException::class);

it('puts the pages of a cluster together', function () {
    $this->actingAs(user())->get('/admin/settings')->assertRedirect(url('/admin/settings/company'));

    $page = $this->get('/admin/settings/billing')->assertOk()
        ->assertSee('duo-with-sub is-start')
        ->assertSeeInOrder(['duo-breadcrumbs', 'href="'.url('/admin/settings').'"', 'Settings', 'aria-current="page"', 'Billing', '<h1>Billing</h1>'], false);

    preg_match('/<nav class="duo-sub-nav".*?<\/nav>/s', $page->getContent(), $nav);
    expect($nav[0])->toContain('Company')->toContain('<a href="'.url('/admin/settings/billing').'"  aria-current="page"')
        ->and(Settings::getPages())->toBe([Company::class, Billing::class]);
});

it('hides a cluster without pages for you, and guards all of its pages', function () {
    $this->actingAs(user());
    panel(fn (Panel $panel) => $panel->pages([Dashboard::class, EmptyCluster::class, ClosedCluster::class, InClosedCluster::class]));

    expect(menu($this->get('/test')))->toBe(['*Dashboard']);
    $this->get('/test/empty-cluster')->assertNotFound();
    $this->get('/test/closed-cluster')->assertForbidden();
    $this->get('/test/closed-cluster/in-closed-cluster')->assertForbidden();
});

final class EmptyCluster extends Cluster {}

final class ClosedCluster extends Cluster
{
    public static function canAccess(): bool
    {
        return false;
    }
}

final class InClosedCluster extends Page
{
    protected static string $view = 'workbench::admin.plain';

    protected static string $cluster = ClosedCluster::class;
}

it('has a width, a place for related pages, and a layout without the menu', function () {
    $this->actingAs(user());
    $this->get('/admin/orders')->assertSee('duo-width-normal');
    $this->get('/admin/orders/returned')->assertSee('duo-width-narrow');

    panel(fn (Panel $panel) => $panel->maxContentWidth(Width::Full)->breadcrumbs(false)->subNavigationPosition(SubNavigationPosition::Top)->pages([Dashboard::class, Settings::class, Company::class, FocusPage::class]));
    $this->get('/test')->assertSee('duo-width-full');
    $this->get('/test/settings/company')->assertSee('duo-with-sub is-top')->assertDontSee('duo-breadcrumbs');
    $this->get('/test/focus-page')->assertOk()->assertSee('duo-focus-bar')->assertDontSee('duo-topbar"', false)->assertSee('href="'.url('/test').'"', false);
});

final class FocusPage extends Page
{
    protected static string $view = 'workbench::admin.plain';

    protected static string $layout = 'duo::panels.focus';
}

it('says so when a page has no view', function () {
    $page = new class extends Page {};
    expect(fn () => Livewire::actingAs(user())->test($page::class))->toThrow('needs a view');
});

it('shows widgets on the dashboard, in order and in columns', function () {
    $this->actingAs(user())->get('/admin')->assertOk()
        ->assertSee('style="--duo-columns: 2"', false)
        ->assertSeeInOrder(['Welcome, Ada Example', 'Open orders'])
        ->assertDontSee('Profit');

    $this->flushSession()->actingAs(user(['role' => 'owner']))->get('/admin')->assertSee('Profit');
});

it('guards widgets on every request', function () {
    $owner = user(['role' => 'owner']);
    $widget = Livewire::actingAs($owner)->test(OwnerOnly::class)->assertOk();
    $owner->update(['role' => 'admin']);
    $widget->call('$refresh')->assertForbidden();

    Livewire::test(OpenOrders::class)->call('refresh')->assertSet('count', 3);
});

it('can have a second dashboard, and says so when a dashboard is empty', function () {
    panel(fn (Panel $panel) => $panel->pages([Dashboard::class, Sales::class])->widgets([OwnerOnly::class]));
    $this->actingAs(user())->get('/test')->assertSee('Nothing here yet');
    $this->get('/test/sales')->assertOk()->assertSee('<h1>Sales</h1>', false)->assertSee('style="--duo-columns: 3"', false)->assertSee('style="--duo-span: 2"', false);
});

final class Sales extends Dashboard
{
    protected static string $title = 'Sales';

    protected function getWidgets(): array
    {
        return [WideOrders::class, OpenOrders::class];
    }

    protected function getColumns(): int
    {
        return 3;
    }
}

final class WideOrders extends OpenOrders
{
    protected static int $span = 2;
}

it('helps the developer on their own computer only', function () {
    $this->actingAs(user())->get('/admin')->assertDontSee('make:duo-page');
    app()->detectEnvironment(fn () => 'local');
    Livewire::test(Welcome::class)->assertSee('php artisan make:duo-page Reports --panel=admin');
});
