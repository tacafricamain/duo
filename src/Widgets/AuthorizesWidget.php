<?php

declare(strict_types=1);

namespace Duo\Widgets;

/** In a trait, so that a widget can have a boot() of its own without switching this off. */
trait AuthorizesWidget
{
    final public function bootAuthorizesWidget(): void
    {
        abort_unless(static::canView(), 403);
    }
}
