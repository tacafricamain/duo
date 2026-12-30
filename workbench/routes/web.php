<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Workbench\App\Clients;
use Workbench\App\Livewire\ClientForm;
use Workbench\App\Livewire\ClientList;
use Workbench\App\Livewire\ClientWizard;
use Workbench\App\Livewire\DoctorForm;
use Workbench\App\Livewire\EveryAction;
use Workbench\App\Livewire\EveryField;
use Workbench\App\Livewire\EveryTable;
use Workbench\App\Livewire\Live;
use Workbench\App\Livewire\VisitList;

// Every page takes ?theme=dark, ?dir=rtl and ?color=%23c2410c.
Route::view('/', 'workbench::gallery.home');
Route::livewire('/gallery/live', Live::class);

Route::livewire('/actions/every', EveryAction::class);
Route::livewire('/actions/clients', ClientList::class);

Route::livewire('/tables/every', EveryTable::class);
Route::livewire('/tables/visits', VisitList::class);
Route::livewire('/tables/doctor/{doctor}', DoctorForm::class);

Route::livewire('/forms/fields', EveryField::class);
Route::livewire('/forms/wizard', ClientWizard::class);
Route::livewire('/forms/client/{client?}', ClientForm::class);

Route::get('/gallery/{page}', fn (string $page) => view("workbench::gallery.{$page}"))
    ->whereIn('page', ['buttons', 'status', 'fields', 'choices', 'pickers', 'containers', 'overlays', 'icons']);

Route::get('/examples/clients', fn () => view('workbench::examples.clients', ['clients' => Clients::page()]));
// A logo for light and one for dark mode.
foreach (['logo' => '#0b57d0', 'logo-dark' => '#a8c7fa'] as $name => $color) {
    Route::get("/examples/{$name}.svg", fn () => response("<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 96 32\"><rect width=\"32\" height=\"32\" rx=\"8\" fill=\"{$color}\"/><rect x=\"40\" y=\"10\" width=\"56\" height=\"12\" rx=\"6\" fill=\"{$color}\"/></svg>", headers: ['Content-Type' => 'image/svg+xml']));
}

Route::view('/examples/client', 'workbench::examples.client');
Route::view('/examples/focus', 'workbench::examples.focus');
Route::view('/examples/sign-in', 'workbench::examples.sign-in');

// A plain form that always fails, to show errors and the old input.
Route::post('/gallery/fields', function (): void {
    request()->validate(['full_name' => 'required|min:3', 'address.city' => 'required', 'state' => 'required', 'about' => 'required', 'terms' => 'accepted', 'contact' => 'required']);
});
Route::post('/gallery/saved', fn () => back()->with('duo.snackbar', 'Client saved'));
