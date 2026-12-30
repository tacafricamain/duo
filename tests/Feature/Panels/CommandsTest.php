<?php

declare(strict_types=1);

use App\Providers\Duo\AdminPanelProvider;
use Duo\Panels\Discovery\Discovery;
use Duo\Panels\Discovery\Manifest;
use Duo\Panels\Pages\Cluster;
use Duo\Panels\Pages\Page;
use Duo\Panels\Panel;
use Duo\Panels\PanelRegistry;
use Duo\Widgets\Widget;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;
use Workbench\App\Admin\Pages\Orders;
use Workbench\App\Admin\Widgets\OpenOrders;
use Workbench\App\Models\User;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(function () {
    // An empty app of its own, so that nothing is written into the demo app.
    $this->base = sys_get_temp_dir().DIRECTORY_SEPARATOR.'duo-'.bin2hex(random_bytes(6));
    mkdir("{$this->base}/bootstrap/cache", 0755, true);
    mkdir("{$this->base}/app");
    mkdir("{$this->base}/dist");
    file_put_contents("{$this->base}/dist/duo.css", 'styles');
    file_put_contents("{$this->base}/dist/duo.js", 'script');
    file_put_contents("{$this->base}/bootstrap/providers.php", "<?php\n\nreturn [\n    App\\Providers\\AppServiceProvider::class,\n];\n");
    file_put_contents("{$this->base}/composer.json", '{"autoload": {"psr-4": {"App\\\\": "app/"}}}');

    $this->app->setBasePath($this->base);
    $this->app->usePublicPath("{$this->base}/public");
    // The app decided where to copy the assets when it started, so this has to be told as well.
    ServiceProvider::$publishGroups['duo-assets'] = ["{$this->base}/dist" => "{$this->base}/public/vendor/duo"];
    $this->app->singleton(Manifest::class, fn () => new Manifest(new Filesystem, "{$this->base}/bootstrap/cache/duo.php"));
});

afterEach(fn () => (new Filesystem)->deleteDirectory($this->base));

/** An app with one panel called admin, as after duo:install. */
function appWithPanel(?Closure $describe = null): Panel
{
    app()->instance(PanelRegistry::class, $registry = new PanelRegistry);
    $registry->add(fn () => ($describe ?? fn (Panel $panel) => $panel->login()->discoverPages()->discoverWidgets())(Panel::make('admin')->path('admin')->default()));

    return Panel::get();
}

function output(string $command, array $with = []): string
{
    Artisan::call($command, ['--no-interaction' => true, ...$with]);

    return Artisan::output();
}

it('installs with one command', function () {
    app()->instance(PanelRegistry::class, new PanelRegistry);
    $said = output('duo:install');

    expect($said)->toContain('make:duo-user')->toContain('/admin')
        ->and("{$this->base}/public/vendor/duo/duo.css")->toBeFile()
        ->and(file_get_contents("{$this->base}/bootstrap/providers.php"))->toContain('App\Providers\Duo\AdminPanelProvider::class');

    $provider = file_get_contents("{$this->base}/app/Providers/Duo/AdminPanelProvider.php");
    expect($provider)->toContain('namespace App\Providers\Duo;')->toContain('->default()')->toContain("->path('admin')");

    // What it wrote works.
    require "{$this->base}/app/Providers/Duo/AdminPanelProvider.php";
    $panel = (new AdminPanelProvider(app()))->panel(Panel::make());
    expect($panel->getId())->toBe('admin')->and($panel->isDefault())->toBeTrue()->and($panel->getLoginUrl(...))->toBeCallable();
});

it('can be run again without harm', function () {
    appWithPanel();
    expect(output('duo:install'))->toContain('is there already')->and("{$this->base}/app/Providers/Duo/AdminPanelProvider.php")->not->toBeFile();
});

it('makes a second panel that doesn\'t take over', function () {
    appWithPanel();
    output('make:duo-panel', ['id' => 'Customer Portal']);
    expect(file_get_contents("{$this->base}/app/Providers/Duo/CustomerPortalPanelProvider.php"))->toContain("->id('customer-portal')")->not->toContain('->default()');
    expect(output('make:duo-panel', ['id' => '4']))->toContain('has to start with a letter');
});

it('makes pages, clusters and widgets that work', function () {
    $panel = appWithPanel();
    output('make:duo-cluster', ['name' => 'Settings']);
    require "{$this->base}/app/Duo/Admin/Pages/Settings.php";
    appWithPanel(fn (Panel $panel) => $panel->pages(['App\Duo\Admin\Pages\Settings']));

    output('make:duo-page', ['name' => 'Shop/open orders']);
    output('make:duo-page', ['name' => 'Company', '--cluster' => 'settings']);
    output('make:duo-widget', ['name' => 'Profit']);

    foreach (['Pages/Shop/OpenOrders', 'Pages/Settings/Company', 'Widgets/Profit'] as $file) {
        require "{$this->base}/app/Duo/Admin/{$file}.php";
    }

    $page = 'App\Duo\Admin\Pages\Shop\OpenOrders';
    $company = 'App\Duo\Admin\Pages\Settings\Company';
    expect(is_subclass_of($page, Page::class))->toBeTrue()
        ->and($page::getPath())->toBe('open-orders')
        ->and($page::getNavigationLabel())->toBe('Open orders')
        ->and($company::getCluster())->toBe('App\Duo\Admin\Pages\Settings')
        ->and($company::getPath())->toBe('settings/company')
        ->and(is_subclass_of('App\Duo\Admin\Pages\Settings', Cluster::class))->toBeTrue()
        ->and(is_subclass_of('App\Duo\Admin\Widgets\Profit', Widget::class))->toBeTrue();

    foreach (['pages/shop/open-orders', 'pages/settings/company', 'widgets/profit'] as $view) {
        expect("{$this->base}/resources/views/duo/admin/{$view}.blade.php")->toBeFile();
    }

    // Discovery finds what the commands made.
    expect(Discovery::classes("{$this->base}/app/Duo/Admin/Pages", 'App\Duo\Admin\Pages', Page::class))
        ->toBe(['App\Duo\Admin\Pages\Settings', $company, $page]);
});

it('doesn\'t replace your files, unless you say so', function () {
    appWithPanel();
    $file = "{$this->base}/app/Duo/Admin/Pages/Reports.php";
    output('make:duo-page', ['name' => 'Reports']);
    file_put_contents($file, 'mine');

    expect(output('make:duo-page', ['name' => 'Reports']))->toContain('exists already')->and(file_get_contents($file))->toBe('mine');
    output('make:duo-page', ['name' => 'Reports', '--force' => true]);
    expect(file_get_contents($file))->toContain('class Reports extends Page');
});

it('refuses names that can\'t be a class', function (string $name) {
    appWithPanel();
    expect(Artisan::call('make:duo-page', ['name' => $name, '--no-interaction' => true]))->toBe(1)
        ->and("{$this->base}/app/Duo")->not->toBeDirectory();
})->with(['List', 'string', 'Page', '2024', '../', '!!']);

it('stays in the folder of the panel', function () {
    appWithPanel();
    output('make:duo-page', ['name' => '../../../Evil']);
    expect("{$this->base}/Evil.php")->not->toBeFile()->and("{$this->base}/app/Evil.php")->not->toBeFile();
});

it('uses your own templates', function () {
    appWithPanel();
    mkdir("{$this->base}/stubs/duo", 0755, true);
    file_put_contents("{$this->base}/stubs/duo/widget.stub", '<?php // {{ class }} by us');
    output('make:duo-widget', ['name' => 'Ours']);
    expect(file_get_contents("{$this->base}/app/Duo/Admin/Widgets/Ours.php"))->toBe('<?php // Ours by us');
});

it('says what to do when there is no panel, or another one is meant', function () {
    app()->instance(PanelRegistry::class, new PanelRegistry);
    expect(output('make:duo-page', ['name' => 'Reports']))->toContain('php artisan duo:install');
    appWithPanel();
    expect(output('make:duo-page', ['name' => 'Reports', '--panel' => 'shop']))->toContain('There is: admin.')
        ->and(output('make:duo-page', ['name' => 'Reports', '--cluster' => 'Nope']))->toContain('make:duo-cluster Nope');
});

it('makes a user who can sign in', function () {
    $this->artisan('make:duo-user', ['--panel' => 'admin'])
        ->expectsQuestion('Name', 'Ada')->expectsQuestion('Email address', 'ada@example.com')->expectsQuestion('Password', 'a long password')
        ->expectsOutputToContain('Ada can sign in at')->assertSuccessful();

    $user = User::query()->sole();
    expect($user->hasVerifiedEmail())->toBeTrue()->and(Hash::check('a long password', $user->password))->toBeTrue();

    expect(Artisan::call('make:duo-user', ['--name' => 'B', '--email' => 'ada@example.com', '--password' => 'short', '--panel' => 'admin', '--no-interaction' => true]))->toBe(1)
        ->and(Artisan::output())->toContain('has already been taken')->toContain('at least 8')->and(User::query()->count())->toBe(1);
});

it('saves the list of pages for a live site', function () {
    $manifest = app(Manifest::class);
    expect($manifest->exists())->toBeFalse();

    output('duo:optimize');
    expect($manifest->exists())->toBeTrue()->and($manifest->isCurrent(Panel::all()))->toBeTrue();

    // A new start only reads the list.
    $list = require "{$this->base}/bootstrap/cache/duo.php";
    expect($list['admin']['pages'])->toContain(Orders::class)->and($list['admin']['widgets'])->toContain(OpenOrders::class);
    file_put_contents("{$this->base}/bootstrap/cache/duo.php", '<?php return '.var_export(['admin' => ['resources' => [], 'pages' => [Orders::class], 'widgets' => [], 'components' => []]], true).';');
    app()->forgetInstance(Manifest::class);
    expect(appWithPanel()->getPages())->toBe([Orders::class]);
    expect(app(Manifest::class)->isCurrent(Panel::all()))->toBeFalse();

    output('duo:optimize-clear');
    expect("{$this->base}/bootstrap/cache/duo.php")->not->toBeFile();
});

it('is part of php artisan optimize', function () {
    expect(array_keys(ServiceProvider::$optimizeCommands))->toContain('duo')
        ->and(ServiceProvider::$optimizeCommands['duo'])->toBe('duo:optimize')
        ->and(ServiceProvider::$optimizeClearCommands['duo'])->toBe('duo:optimize-clear');
});

it('checks the setup, and says how to fix it', function () {
    // Nothing published yet.
    expect(Artisan::call('duo:doctor'))->toBe(1)->and(Artisan::output())->toContain('vendor:publish --tag=duo-assets');

    $this->artisan('vendor:publish', ['--tag' => 'duo-assets'])->assertSuccessful();
    expect(output('duo:doctor'))->toContain('Duo is set up well.')->not->toContain('PROBLEM');

    file_put_contents("{$this->base}/public/vendor/duo/duo.js", 'old');
    expect(output('duo:doctor'))->toContain('There is 1 problem to fix.');
});

it('is stricter about a live site', function () {
    $this->artisan('vendor:publish', ['--tag' => 'duo-assets'])->assertSuccessful();
    config(['app.debug' => true, 'mail.default' => 'log', 'auth.providers.users.model' => Illuminate\Foundation\Auth\User::class]);

    $said = output('duo:doctor', ['--live' => true]);
    expect($said)->toContain('Set APP_DEBUG=false')->toContain('Set MAIL_MAILER')->toContain('Implement Duo\Panels\Contracts\DuoUser on it')->toContain('php artisan optimize')->toContain('problems to fix');
});

it('notices that another route took the address of a panel', function () {
    $this->artisan('vendor:publish', ['--tag' => 'duo-assets'])->assertSuccessful();
    app('router')->get('/admin', fn () => 'mine');
    app('router')->getRoutes()->refreshNameLookups();
    expect(output('duo:doctor'))->toContain('Another route of your app also uses "/admin"');
});

it('says what it is in php artisan about', function () {
    expect(output('about'))->toContain('Duo')->toContain('admin, staff');
});
