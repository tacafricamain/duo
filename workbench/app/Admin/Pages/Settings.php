<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Pages;

use Duo\Panels\Pages\Cluster;
use Duo\Support\Symbol;

class Settings extends Cluster
{
    protected static Symbol $icon = Symbol::Settings;

    protected static string $navigationGroup = 'More';
}
