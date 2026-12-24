<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Widgets;

use Duo\Widgets\Widget;

class OpenOrders extends Widget
{
    protected static string $view = 'workbench::admin.open-orders';

    public int $count = 2;

    public function refresh(): void
    {
        $this->count++;
    }
}
