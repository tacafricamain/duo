<?php

declare(strict_types=1);

namespace Workbench\App\Staff\Pages;

use Duo\Panels\Pages\Page;

/** Without the menu, so that nothing distracts from the task. */
class Handover extends Page
{
    protected static string $view = 'workbench::admin.plain';

    protected static string $layout = 'duo::panels.focus';

    protected static int $navigationSort = 10;
}
