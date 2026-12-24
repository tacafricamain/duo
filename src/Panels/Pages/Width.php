<?php

declare(strict_types=1);

namespace Duo\Panels\Pages;

enum Width: string
{
    /** For reading and for forms. */
    case Narrow = 'narrow';

    case Normal = 'normal';

    /** The whole window, for very wide tables. */
    case Full = 'full';
}
