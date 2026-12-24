<?php

declare(strict_types=1);

namespace Workbench\App\Admin\Pages;

use Duo\Panels\Pages\Page;
use Illuminate\Support\Facades\Auth;

/** Only for the owner. */
class Secret extends Page
{
    protected static string $view = 'workbench::admin.plain';

    public static function canAccess(): bool
    {
        return Auth::user()?->getAttribute('role') === 'owner';
    }
}
