<?php

declare(strict_types=1);

namespace Duo\Panels\Pages;

/** On narrow screens it is always above the page. */
enum SubNavigationPosition: string
{
    case Start = 'start';
    case End = 'end';
    case Top = 'top';
}
