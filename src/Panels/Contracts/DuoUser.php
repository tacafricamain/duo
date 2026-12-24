<?php

declare(strict_types=1);

namespace Duo\Panels\Contracts;

use Duo\Panels\Panel;

/** Your user model says who may enter a panel. Without this, only your own computer lets people in. */
interface DuoUser
{
    public function canAccessPanel(Panel $panel): bool;
}
