<?php

declare(strict_types=1);

namespace Duo\Panels\Http\Middleware;

use Closure;
use Duo\Panels\Panel;
use Illuminate\Http\Request;

/** Says which panel a request is for. It comes first, so that everything after it can ask Panel::current(). */
final class UsePanel
{
    public function handle(Request $request, Closure $next, string $panel): mixed
    {
        Panel::get($panel)->use();

        return $next($request);
    }
}
