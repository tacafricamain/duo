<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Widgets;

use Duo\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class OwnerOnly extends Widget
{
    protected static string $view = 'workbench::admin.owner-only';

    public static function canView(): bool
    {
        return Auth::user()?->getAttribute('role') === 'owner';
    }
}
