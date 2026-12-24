<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Workbench\App\Clients;
use Workbench\App\Livewire\Live;

// Every page takes ?theme=dark, ?dir=rtl and ?color=%23c2410c.
Route::view('/', 'workbench::gallery.home');
Route::livewire('/gallery/live', Live::class);

Route::get('/gallery/{page}', fn (string $page) => view("workbench::gallery.{$page}"))
    ->whereIn('page', ['buttons', 'status', 'fields', 'choices', 'pickers', 'containers', 'overlays', 'icons']);

Route::get('/examples/clients', fn () => view('workbench::examples.clients', ['clients' => Clients::page()]));
Route::view('/examples/client', 'workbench::examples.client');
Route::view('/examples/focus', 'workbench::examples.focus');
Route::view('/examples/sign-in', 'workbench::examples.sign-in');

// A plain form that always fails, to show errors and the old input.
Route::post('/gallery/fields', function (): void {
    request()->validate(['full_name' => 'required|min:3', 'address.city' => 'required', 'state' => 'required', 'about' => 'required', 'terms' => 'accepted', 'contact' => 'required']);
});
Route::post('/gallery/saved', fn () => back()->with('duo.snackbar', 'Client saved'));
