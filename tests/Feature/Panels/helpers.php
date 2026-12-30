<?php

declare(strict_types=1);

use Duo\Panels\Discovery\Manifest;
use Duo\Panels\Panel;
use Duo\Panels\PanelRegistry;
use Duo\Panels\Routing\Components;
use Duo\Panels\Routing\Routes;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Testing\TestResponse;
use Workbench\App\Models\User;

/** Someone who can sign in. */
function user(array $with = []): User
{
    static $number = 0;
    $number++;

    return User::query()->forceCreate(['name' => 'Ada Example', 'email' => "ada{$number}@example.com", 'role' => 'admin', 'password' => 'correct horse', 'email_verified_at' => now(), ...$with])->refresh();
}

/**
 * Adds a panel to the running app, as a panel provider would.
 *
 * @param  Closure(Panel): Panel  $describe
 */
function panel(Closure $describe): Panel
{
    $before = array_keys(Panel::all());
    app(PanelRegistry::class)->add(fn (): Panel => $describe(Panel::make('test')->path('test')));
    $panel = array_values(array_diff_key(Panel::all(), array_flip($before)))[0];

    return start($panel);
}

/** Gives a panel its routes, and its pages a name for Livewire. */
function start(Panel $panel): Panel
{
    Components::register($panel);
    Routes::register($panel);
    Route::getRoutes()->refreshNameLookups();

    return $panel;
}

/** @return list<string> The texts of the links in the menu, and which one is current */
function menu(TestResponse $page): array
{
    preg_match('/<nav class="duo-nav".*?<\/nav>/s', $page->getContent(), $nav);
    preg_match_all('/<a href="[^"]*"([^>]*)>.*?<\/svg><span>\s*(.*?)\s*(?:<\/span>)/s', $nav[0] ?? '', $links, PREG_SET_ORDER);

    return array_map(fn (array $link): string => (str_contains($link[1], 'aria-current') ? '*' : '').trim(strip_tags($link[2])), $links);
}

/** An empty app of its own, so that nothing is written into the demo app. Returns its folder, which the test has to delete. */
function emptyApp(): string
{
    $base = sys_get_temp_dir().DIRECTORY_SEPARATOR.'duo-'.bin2hex(random_bytes(6));
    mkdir("{$base}/bootstrap/cache", 0755, true);
    mkdir("{$base}/app");
    mkdir("{$base}/dist");
    file_put_contents("{$base}/dist/duo.css", 'styles');
    file_put_contents("{$base}/dist/duo.js", 'script');
    file_put_contents("{$base}/bootstrap/providers.php", "<?php\n\nreturn [\n    App\\Providers\\AppServiceProvider::class,\n];\n");
    file_put_contents("{$base}/composer.json", '{"autoload": {"psr-4": {"App\\\\": "app/"}}}');

    app()->setBasePath($base);
    app()->usePublicPath("{$base}/public");
    // The app decided where to copy the assets when it started, so this has to be told as well.
    ServiceProvider::$publishGroups['duo-assets'] = ["{$base}/dist" => "{$base}/public/vendor/duo"];
    app()->singleton(Manifest::class, fn () => new Manifest(new Filesystem, "{$base}/bootstrap/cache/duo.php"));

    return $base;
}

/** An app with one panel called admin, as after duo:install. */
function appWithPanel(?Closure $describe = null): Panel
{
    app()->instance(PanelRegistry::class, $registry = new PanelRegistry);
    $registry->add(fn () => ($describe ?? fn (Panel $panel) => $panel->login()->discoverResources()->discoverPages()->discoverWidgets())(Panel::make('admin')->path('admin')->default()));

    return Panel::get();
}

function output(string $command, array $with = []): string
{
    Artisan::call($command, ['--no-interaction' => true, ...$with]);

    return Artisan::output();
}
