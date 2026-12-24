<?php

declare(strict_types=1);

// Shows the prototypes in a browser:
//
//   php -S localhost:8123 prototypes/server.php
//
// Then open http://localhost:8123 (Duo's view) or /by-hand (the hand-written view).
// Add ?as=staff or ?as=viewer to change who you are, ?seed=188038 for another brand colour,
// ?theme=dark for dark mode. Delete prototypes/storage to start over.

use Duo\DuoServiceProvider;
use Duo\Prototypes\Demo\DemoServiceProvider;
use Duo\Prototypes\PrototypeServiceProvider;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\Foundation\Application;

if (PHP_SAPI !== 'cli-server') {
    exit("Run: php -S localhost:8123 prototypes/server.php\n");
}

require __DIR__.'/../vendor/autoload.php';

$app = Application::create(options: ['extra' => ['dont-discover' => ['*'], 'providers' => [
    DemoServiceProvider::class,
    LivewireServiceProvider::class,
    DuoServiceProvider::class,
    PrototypeServiceProvider::class,
]]]);

$kernel = $app->make(Kernel::class);
$request = Request::capture();
$response = $kernel->handle($request)->send();
$kernel->terminate($request, $response);
