<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Pages;

use Duo\Panels\Pages\Page;
use Duo\Support\Symbol;
use Workbench\App\ManagesVisits;

/** The same table in a panel. A page with a table needs no view. */
class Visits extends Page
{
    use ManagesVisits;

    protected static Symbol $icon = Symbol::CalendarMonth;

    protected static string $navigationGroup = 'Shop';

    protected static int $navigationSort = 6;
}
