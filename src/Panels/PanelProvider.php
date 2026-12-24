<?php

declare(strict_types=1);

namespace Duo\Panels;

use Illuminate\Support\ServiceProvider;

/** Extend this once per panel, and list your class in bootstrap/providers.php. */
abstract class PanelProvider extends ServiceProvider
{
    abstract public function panel(Panel $panel): Panel;

    public function register(): void
    {
        $this->app->make(PanelRegistry::class)->add(fn (): Panel => $this->panel(Panel::make()));
    }
}
