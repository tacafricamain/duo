<?php

declare(strict_types=1);

namespace Duo\Panels;

/** How much room things take. Compact shows more rows at once. On touch screens everything stays large enough to tap. */
enum Density
{
    case Comfortable;
    case Compact;
}
