<?php

declare(strict_types=1);

namespace Duo\Panels\Routing;

use Duo\Panels\Http\Controllers\ConfirmEmailChange;
use Duo\Panels\Http\Controllers\Home;
use Duo\Panels\Http\Controllers\SignOut;
use Duo\Panels\Http\Controllers\VerifyEmail;
use Duo\Panels\Http\Middleware\Authenticate;
use Duo\Panels\Http\Middleware\AuthenticateSession;
use Duo\Panels\Http\Middleware\EnsureEmailIsVerified;
use Duo\Panels\Http\Middleware\UsePanel;
use Duo\Panels\Panel;
use Illuminate\Support\Facades\Route;
use LogicException;

/**
 * Every address of a panel. Names are predictable: duo.{panel}.pages.{page}, and duo.{panel}.auth.{screen}
 * for the account pages. There are no closures, so php artisan route:cache works.
 */
final class Routes
{
    public static function register(Panel $panel): void
    {
        self::checkAddresses($panel);

        foreach ($panel->getDomains() ?: [null] as $domain) {
            Route::group([
                'as' => $panel->routeName('', $domain),
                'prefix' => $panel->getPath(),
                'middleware' => [UsePanel::class.':'.$panel->getId(), ...$panel->getMiddleware()],
                ...$domain === null ? [] : ['domain' => $domain],
            ], fn () => self::panel($panel));
        }
    }

    private static function panel(Panel $panel): void
    {
        self::forEveryone($panel);

        Route::middleware([Authenticate::class, AuthenticateSession::class])->group(function () use ($panel): void {
            self::account($panel);

            Route::middleware([EnsureEmailIsVerified::class, ...$panel->getAuthMiddleware()])->group(fn () => self::pages($panel));
        });
    }

    private static function forEveryone(Panel $panel): void
    {
        $screen = function (string $name, string $path) use ($panel): void {
            if (($page = $panel->getAccountPage($name)) !== null) {
                Route::livewire($path, $page)->name("auth.{$name}");
            }
        };

        $screen('login', $panel->getPathFor('login'));
        $screen('register', $panel->getPathFor('register'));
        $screen('password-reset.request', $panel->getPathFor('password-reset'));
        $screen('password-reset.reset', $panel->getPathFor('password-reset').'/{token}');
        $screen('email-change.stop', $panel->getPathFor('email-change').'/stop/{account}/{token}');

        foreach ($panel->getRoutes() as $routes) {
            $routes($panel);
        }
    }

    /** For someone who has signed in but maybe not verified their address. */
    private static function account(Panel $panel): void
    {
        // Signing out must work for someone who may not enter, too.
        Route::post($panel->getPathFor('logout'), SignOut::class)->name('auth.logout')->withoutMiddleware([Authenticate::class, AuthenticateSession::class]);

        if (($prompt = $panel->getAccountPage('email-verification.prompt')) !== null) {
            Route::livewire($panel->getPathFor('email-verification'), $prompt)->name('auth.email-verification.prompt');
            Route::get($panel->getPathFor('email-verification').'/{id}/{hash}', VerifyEmail::class)->middleware(['signed', 'throttle:10,1'])->name('auth.email-verification.verify');
        }

        if ($panel->hasEmailChangeVerification()) {
            Route::get($panel->getPathFor('email-change').'/{token}', ConfirmEmailChange::class)->middleware('throttle:10,1')->name('auth.email-change.confirm');
        }
    }

    private static function pages(Panel $panel): void
    {
        if (($profile = $panel->getAccountPage('profile')) !== null) {
            Route::livewire($panel->getPathFor('profile'), $profile)->name('auth.profile');
        }

        foreach ($panel->getPages() as $page) {
            $page::routes($panel);
        }

        self::resources($panel);

        foreach ($panel->getAuthenticatedRoutes() as $routes) {
            $routes($panel);
        }

        if (! array_filter($panel->getPages(), fn (string $page): bool => $page::getPath() === '')) {
            Route::get('/', Home::class)->name('home');
        }
    }

    private static function resources(Panel $panel): void
    {
        $pages = [];

        foreach ($panel->getResources() as $resource) {
            foreach (array_keys($resource::getPages()) as $page) {
                $pages[] = [$resource, $page];
            }
        }

        // The first route that fits is used, so "clients/create" has to come before "clients/{record}".
        usort($pages, fn (array $a, array $b): int => substr_count($a[0]::getPathOf($a[1]), '{') <=> substr_count($b[0]::getPathOf($b[1]), '{'));

        foreach ($pages as [$resource, $page]) {
            $resource::routes($panel, $page);
        }
    }

    /** Laravel would silently use the last of two pages with the same address. */
    private static function checkAddresses(Panel $panel): void
    {
        $seen = [];
        $check = function (string $path, string $who) use (&$seen, $panel): void {
            // {client} and {record} fit the same addresses.
            $place = (string) preg_replace('/\{[^}]*\}/', '{}', $path);

            if (isset($seen[$place])) {
                throw new LogicException("Duo: {$who} and {$seen[$place]} have the same address, \"/{$path}\", in the panel \"{$panel->getId()}\". Give one of them another \$slug, or remove it from the panel.");
            }

            $seen[$place] = $who;
        };

        foreach ($panel->getResources() as $resource) {
            foreach (array_keys($resource::getPages()) as $page) {
                $check($resource::getPathOf($page), "{$resource} (\"{$page}\")");
            }
        }

        foreach ($panel->getPages() as $page) {
            $check($page::getPath(), $page);
        }
    }
}
