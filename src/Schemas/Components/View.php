<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;

/** A Blade view of your own among the components. Components inside it are in {{ $inside() }}. */
final class View extends Layout
{
    /** @param  array<string, mixed>|Closure  $data */
    private function __construct(protected string $view, private readonly array|Closure $data) {}

    /** @param  array<string, mixed>|Closure  $data  Variables for the view */
    public static function make(string $view, array|Closure $data = []): static
    {
        return new self($view, $data);
    }

    protected function props(): array
    {
        return (array) $this->evaluate($this->data);
    }
}
