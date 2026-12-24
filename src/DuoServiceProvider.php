<?php

declare(strict_types=1);

namespace Duo;

use Duo\Ui\Commands\IconCommand;
use Illuminate\Support\ServiceProvider;

final class DuoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/duo.php', 'duo');
    }

    public function boot(): void
    {
        // Gives <x-duo::button> and the others in resources/views/components.
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'duo');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'duo');

        if ($this->app->runningInConsole()) {
            $this->commands([IconCommand::class]);

            // Laravel publishes "laravel-assets" by itself after every composer update.
            $this->publishes([__DIR__.'/../dist' => public_path('vendor/duo')], ['duo-assets', 'laravel-assets']);
            $this->publishes([__DIR__.'/../config/duo.php' => config_path('duo.php')], 'duo-config');
            $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/duo')], 'duo-views');
            $this->publishes([__DIR__.'/../resources/lang' => $this->app->langPath('vendor/duo')], 'duo-lang');
        }
    }
}
