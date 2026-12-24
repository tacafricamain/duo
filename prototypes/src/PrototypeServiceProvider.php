<?php

declare(strict_types=1);

namespace Duo\Prototypes;

use Duo\Prototypes\Colors\SeedPalette;
use Duo\Prototypes\Demo\Client;
use Duo\Prototypes\Demo\ClientPolicy;
use Duo\Prototypes\Demo\DefaultClients;
use Duo\Prototypes\Demo\Doctor;
use Duo\Prototypes\Demo\DoctorPolicy;
use Duo\Prototypes\Demo\HandWrittenClients;
use Duo\Prototypes\Demo\SignInAs;
use Duo\Prototypes\Demo\Speciality;
use Duo\Prototypes\Demo\SpecialityPolicy;
use Duo\Prototypes\Demo\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

require_once __DIR__.'/Demo/models.php';

final class PrototypeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config()->set('auth.providers.users.model', User::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'duo-prototypes');

        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(Doctor::class, DoctorPolicy::class);
        Gate::policy(Speciality::class, SpecialityPolicy::class);

        Livewire::component('default-clients', DefaultClients::class);
        Livewire::component('hand-written-clients', HandWrittenClients::class);

        Route::get('/duo.css', fn () => response(
            SeedPalette::from('#'.request('seed', '0b57d0'))->css().file_get_contents(__DIR__.'/../resources/duo.css'),
        )->header('Content-Type', 'text/css'));
        Route::get('/duo.js', fn () => response((string) file_get_contents(__DIR__.'/../resources/duo.js'))->header('Content-Type', 'text/javascript'));

        Route::middleware(['web', SignInAs::class])->group(function (): void {
            Route::get('/', DefaultClients::class);
            Route::get('/by-hand', HandWrittenClients::class);
        });
    }
}
