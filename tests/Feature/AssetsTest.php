<?php

declare(strict_types=1);

use Duo\DuoServiceProvider;
use Illuminate\Support\ServiceProvider;

it('publishes the compiled assets', function (string $tag) {
    $paths = ServiceProvider::pathsToPublish(DuoServiceProvider::class, $tag);

    expect($paths)->toBe([dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'src/../dist' => public_path('vendor/duo')]);
})->with(['duo-assets', 'laravel-assets']);

it('shows the workbench', function () {
    $this->get('/')->assertOk()->assertSee('Duo workbench');
});
