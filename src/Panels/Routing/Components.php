<?php

declare(strict_types=1);

namespace Duo\Panels\Routing;

use Duo\Panels\Panel;
use Livewire\Livewire;

/** Pages and widgets can be anywhere, so Livewire has to be told about them. */
final class Components
{
    public static function register(Panel $panel): void
    {
        foreach ([...$panel->getPages(), ...$panel->getWidgets(), ...$panel->getLivewireComponents(), ...array_values($panel->getAccountPages())] as $component) {
            Livewire::component(str_replace('\\', '.', $component), $component);
        }

        foreach ($panel->getResources() as $resource) {
            $resource::registerPages();
        }
    }
}
