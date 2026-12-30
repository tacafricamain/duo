<?php

declare(strict_types=1);

namespace Duo\Benchmark;

use Duo\Prototypes\Demo\SignInAs;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/** Production settings, and the Filament table's page. Must be the first provider in the list. */
final class BenchmarkServiceProvider extends ServiceProvider
{
    public static string $database = '';

    public function register(): void
    {
        $storage = dirname(__DIR__, 2).'/storage';

        config()->set([
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'cache.default' => 'array',
            'session.driver' => 'array',
            'view.compiled' => "{$storage}/views",
            'database.default' => 'bench',
            'database.connections.bench' => ['driver' => 'sqlite', 'database' => self::$database, 'prefix' => ''],
        ]);
        $this->app['env'] = 'production';
    }

    public function boot(): void
    {
        // Requests come from a script, not a browser, so there is no token to check.
        PreventRequestForgery::except(['*']);

        $this->loadViewsFrom(__DIR__.'/../views', 'duo-benchmark');
        Livewire::component('filament-clients', FilamentClients::class);
        Livewire::component('duo-clients', DuoClients::class);
        Route::middleware(['web', SignInAs::class])->group(function (): void {
            Route::get('/filament', FilamentClients::class);
            Route::get('/duo', DuoClients::class);
        });
    }
}
