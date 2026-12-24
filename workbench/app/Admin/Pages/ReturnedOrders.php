<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Pages;

use Duo\Panels\Pages\Page;
use Duo\Panels\Pages\Width;
use Duo\Support\Symbol;

class ReturnedOrders extends Page
{
    protected static string $view = 'workbench::admin.plain';

    protected static string $slug = 'orders/returned';

    protected static Symbol $icon = Symbol::Undo;

    protected static string $navigationGroup = 'Shop';

    protected static string $navigationParent = 'Orders';

    protected static Width $width = Width::Narrow;
}
