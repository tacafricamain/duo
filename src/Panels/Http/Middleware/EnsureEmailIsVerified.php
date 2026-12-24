<?php

declare(strict_types=1);

namespace Duo\Panels\Http\Middleware;

use Closure;
use Duo\Panels\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;

final class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next): mixed
    {
        $panel = Panel::get();
        $user = $panel->guard()->user();

        if ($panel->hasEmailVerification() && $user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            return redirect()->guest($panel->route('auth.email-verification.prompt'));
        }

        return $next($request);
    }
}
