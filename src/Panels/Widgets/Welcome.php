<?php

declare(strict_types=1);

namespace Duo\Panels\Widgets;

use Duo\Panels\Panel;
use Duo\Panels\User;
use Duo\Widgets\Widget;

/** Greets the user. On your own computer it also says how to go on. */
class Welcome extends Widget
{
    protected static string $view = 'duo::panels.widgets.welcome';

    protected static int $sort = -10;

    protected static string $span = 'full';

    protected function getViewData(): array
    {
        return [
            'name' => User::current()?->name,
            'panel' => Panel::get(),
            'steps' => app()->isLocal(),
        ];
    }
}
