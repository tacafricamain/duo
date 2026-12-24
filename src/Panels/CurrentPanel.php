<?php

declare(strict_types=1);

namespace Duo\Panels;

/** Which panel the current request is for. It lives as long as the request, also when the app stays in memory (Octane). */
final class CurrentPanel
{
    public ?Panel $panel = null;
}
