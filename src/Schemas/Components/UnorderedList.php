<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Illuminate\Contracts\Support\Htmlable;

/** A list with dots. */
final class UnorderedList extends Component
{
    protected string $view = 'duo::schemas.unordered-list';

    /** @param  list<string|Htmlable>|Closure  $items */
    private function __construct(private readonly array|Closure $items) {}

    /** @param  list<string|Htmlable>|Closure  $items */
    public static function make(array|Closure $items): static
    {
        return new self($items);
    }

    protected function props(): array
    {
        return ['items' => $this->evaluate($this->items)];
    }
}
