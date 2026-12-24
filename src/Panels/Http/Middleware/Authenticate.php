<?php

declare(strict_types=1);

namespace Duo\Panels\Http\Middleware;

use Duo\Panels\Panel;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

/** Asks people to sign in, and refuses those who may not enter this panel. */
final class Authenticate extends Middleware
{
    /**
     * @param  Request  $request
     * @param  array<int, string>  $guards
     */
    protected function authenticate($request, array $guards): void
    {
        $panel = Panel::get();
        $user = $panel->guard()->user();

        if ($user === null) {
            // Without a sign-in page anywhere, there is nowhere to send people.
            abort_if($panel->getLoginUrl() === null, 403);
            $this->unauthenticated($request, [$panel->getGuardName()]);
        }

        abort_unless($panel->allows($user), 403);
    }

    protected function redirectTo(Request $request): ?string
    {
        return Panel::get()->getLoginUrl();
    }
}
