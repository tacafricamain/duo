<?php

declare(strict_types=1);

namespace Duo;

use Illuminate\Support\ServiceProvider;

final class DuoServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../dist' => public_path('vendor/duo'),
        ], ['duo-assets', 'laravel-assets']);
    }
}
