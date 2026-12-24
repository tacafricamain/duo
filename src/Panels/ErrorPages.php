<?php

declare(strict_types=1);

namespace Duo\Panels;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Shows errors within a panel in the panel's own design. */
final class ErrorPages
{
    /** Null leaves it to Laravel. */
    public static function render(Throwable $error, Request $request): ?Response
    {
        $known = $error instanceof HttpExceptionInterface;

        // While debugging, Laravel's page with the stack trace says more. It also handles whatever isn't an
        // error, such as asking someone to sign in, by itself.
        if ($request->expectsJson() || $request->hasHeader('X-Livewire') || (! $known && (config('app.debug') || ! self::isFailure($error)))) {
            return null;
        }

        try {
            $panel = Panel::current() ?? self::find($request);

            if ($panel === null || ! $panel->hasErrorPages()) {
                return null;
            }

            $panel->use();

            return self::page($panel, $known ? $error->getStatusCode() : 500, $known ? $error->getHeaders() : []);
        } catch (Throwable $second) {
            report($second);

            return null;
        }
    }

    private static function find(Request $request): ?Panel
    {
        // The most precise address first, so that a panel at the root of the site doesn't take them all.
        $panels = Panel::all();
        uasort($panels, fn (Panel $a, Panel $b): int => [count($b->getDomains()) > 0, strlen($b->getPath())] <=> [count($a->getDomains()) > 0, strlen($a->getPath())]);

        foreach ($panels as $panel) {
            if (($panel->getPath() !== '' || $panel->getDomains() !== []) && $panel->covers($request)) {
                return $panel;
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $headers */
    private static function page(Panel $panel, int $status, array $headers): Response
    {
        /** @var array<int|string, array{string, string}> $texts */
        $texts = __('duo::panels.errors', ['panel' => $panel->getBrandName()]);
        [$title, $text] = $texts[$status] ?? $texts[$status < 500 ? 'client' : 'server'];

        return response()->view('duo::panels.error', compact('panel', 'status', 'title', 'text'), $status, $headers);
    }

    /** Laravel also uses exceptions for answers that aren't errors. */
    private static function isFailure(Throwable $error): bool
    {
        return ! $error instanceof AuthenticationException && ! $error instanceof ValidationException && ! $error instanceof HttpResponseException;
    }
}
