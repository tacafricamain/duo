<?php

declare(strict_types=1);

namespace Duo\Panels\Http\Middleware;

use Duo\Panels\Panel;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession as Middleware;

/** Signs out every browser that signed in with an older password. */
final class AuthenticateSession extends Middleware
{
    protected function redirectTo(Request $request): ?string
    {
        return Panel::get()->getLoginUrl();
    }
}
