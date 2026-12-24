<?php

declare(strict_types=1);

use Duo\Panels\Panel;
use Duo\Panels\Routing\Routes;

foreach (Panel::all() as $panel) {
    Routes::register($panel);
}
