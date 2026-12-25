<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;

/** Fields that belong together, such as those of an address, with a small title. */
final class Fieldset extends Layout
{
    protected string $view = 'duo::schemas.fieldset';

    private function __construct(private readonly string|Closure $legend) {}

    public static function make(string|Closure $legend): static
    {
        return new self($legend);
    }

    protected function props(): array
    {
        return ['legend' => $this->evaluate($this->legend), 'columns' => $this->getColumns()];
    }
}
