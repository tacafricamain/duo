<?php

declare(strict_types=1);

namespace Duo;

use Composer\InstalledVersions;
use Duo\Actions\LivewireHooks as ActionHooks;
use Duo\Forms\Commands\MakeFieldCommand;
use Duo\Forms\Commands\MakeFormCommand;
use Duo\Notifications\Inbox;
use Duo\Notifications\Outbox;
use Duo\Panels\Auth\SendVerificationEmail;
use Duo\Panels\Commands;
use Duo\Panels\CurrentPanel;
use Duo\Panels\Discovery\Manifest;
use Duo\Panels\ErrorPages;
use Duo\Panels\Http\Middleware\Authenticate;
use Duo\Panels\Http\Middleware\AuthenticateSession;
use Duo\Panels\Http\Middleware\EnsureEmailIsVerified;
use Duo\Panels\Http\Middleware\UsePanel;
use Duo\Panels\Panel;
use Duo\Panels\PanelRegistry;
use Duo\Panels\Resources\Pages\ResourcePage;
use Duo\Panels\Routing\Components;
use Duo\Schemas\Defaults;
use Duo\Schemas\LivewireHooks;
use Duo\Support\Appearance;
use Duo\Tables\CachedColumnChoices;
use Duo\Tables\Commands\MakeColumnCommand;
use Duo\Tables\Commands\MakeTableCommand;
use Duo\Tables\Contracts\ColumnChoices;
use Duo\Tables\LivewireHooks as TableHooks;
use Duo\Testing\PageTester;
use Duo\Ui\Commands\IconCommand;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

use function Livewire\before;

final class DuoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/duo.php', 'duo');

        $this->app->scoped(Appearance::class);
        $this->app->scoped(CurrentPanel::class);
        $this->app->scoped(Defaults::class);
        $this->app->scoped(Outbox::class);
        $this->app->bindIf(ColumnChoices::class, CachedColumnChoices::class);
        $this->app->singleton(PanelRegistry::class);
        $this->app->singleton(Manifest::class, fn (Application $app): Manifest => new Manifest($app->make('files'), $app->bootstrapPath('cache/duo.php')));
        $this->app->bind(SendEmailVerificationNotification::class, SendVerificationEmail::class);
    }

    public function boot(): void
    {
        // Gives <x-duo::button> and the others in resources/views/components.
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'duo');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'duo');

        LivewireHooks::register();
        ActionHooks::register();
        TableHooks::register();
        // Last, because the others may have something to say.
        Outbox::register();
        Livewire::component('duo-notifications', Inbox::class);
        $this->bootPanels();
        $this->app->runningUnitTests() && PageTester::register();

        if ($this->app->runningInConsole()) {
            $this->addCommands();
        }
    }

    private function bootPanels(): void
    {
        // Livewire repeats these for every request that a page makes later on.
        Livewire::addPersistentMiddleware([UsePanel::class, Authenticate::class, AuthenticateSession::class, EnsureEmailIsVerified::class]);

        // The address of a page of a resource, before the page itself starts.
        before('mount', function (object $component, array $params, mixed $key, mixed $parent, array $attributes = []): void {
            if ($component instanceof ResourcePage) {
                // Livewire only gives mount() what it asks for, and here it asks for nothing.
                $route = request()->route();
                $address = $route instanceof Route && $route->getAction('livewire_component') === $component->getName() ? $route->parameters() : [];
                $taken = (fn (): array => $this->takeAddress([...$address, ...$attributes, ...$params]))->call($component);
                $component->withHtmlAttributes(array_diff_key($attributes, array_flip($taken)));
            }
        });

        foreach (Panel::all() as $panel) {
            Components::register($panel);
        }

        $this->loadRoutesFrom(__DIR__.'/../routes/panels.php');

        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if ($handler instanceof Handler) {
                $handler->renderable(fn (Throwable $error, Request $request): ?Response => ErrorPages::render($error, $request));
            }
        });
    }

    /** Not named bootConsole(): Laravel 13.50 calls a method of that name by itself. */
    private function addCommands(): void
    {
        $this->commands([
            IconCommand::class,
            Commands\InstallCommand::class,
            Commands\DoctorCommand::class,
            Commands\MakePanelCommand::class,
            Commands\MakeResourceCommand::class,
            Commands\EjectCommand::class,
            Commands\MakePageCommand::class,
            Commands\MakeClusterCommand::class,
            Commands\MakeWidgetCommand::class,
            Commands\MakeUserCommand::class,
            MakeFormCommand::class,
            MakeFieldCommand::class,
            MakeTableCommand::class,
            MakeColumnCommand::class,
            Commands\OptimizeCommand::class,
            Commands\OptimizeClearCommand::class,
        ]);

        // Part of php artisan optimize and optimize:clear.
        $this->optimizes('duo:optimize', 'duo:optimize-clear', 'duo');

        AboutCommand::add('Duo', fn (): array => [
            'Version' => (string) InstalledVersions::getPrettyVersion('duo/duo'),
            'Panels' => implode(', ', array_keys(Panel::all())) ?: 'none',
        ]);

        // Laravel publishes "laravel-assets" by itself after every composer update.
        $this->publishes([__DIR__.'/../dist' => public_path('vendor/duo')], ['duo-assets', 'laravel-assets']);
        $this->publishes([__DIR__.'/../config/duo.php' => config_path('duo.php')], 'duo-config');
        $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/duo')], 'duo-views');
        $this->publishes([__DIR__.'/../resources/lang' => $this->app->langPath('vendor/duo')], 'duo-lang');
        $this->publishes([__DIR__.'/../stubs' => base_path('stubs/duo')], 'duo-stubs');
    }
}
