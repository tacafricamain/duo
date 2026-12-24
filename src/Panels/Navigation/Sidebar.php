<?php

declare(strict_types=1);

namespace Duo\Panels\Navigation;

/** What the menu button does on wide screens. On narrow ones it always opens the menu over the page. */
enum Sidebar: string
{
    /** Shrinks the menu to its icons. */
    case Rail = 'rail';

    /** Hides the menu altogether. */
    case Hidden = 'hidden';

    /** The menu always stays, and there is no button. */
    case Fixed = 'fixed';
}
