<?php

declare(strict_types=1);

namespace Duo\Prototypes\Demo;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** The demo signs you in as whoever ?as= names. There is no real sign-in here. */
final class SignInAs
{
    private const USERS = ['admin' => 1, 'staff' => 2, 'viewer' => 3, 'other' => 4];

    public function handle(Request $request, Closure $next): Response
    {
        Auth::loginUsingId(self::USERS[$request->query('as', 'admin')] ?? 1);

        return $next($request);
    }
}
