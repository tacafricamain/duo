<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Pages\Settings;

use Duo\Panels\Pages\Page;
use Duo\Support\Symbol;
use Workbench\App\Admin\Pages\Settings;

class Company extends Page
{
    protected static string $view = 'workbench::admin.plain';

    protected static string $cluster = Settings::class;

    protected static Symbol $icon = Symbol::Apartment;

    protected static int $navigationSort = 1;
}
