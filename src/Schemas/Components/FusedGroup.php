<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;

/** Fields joined into one, with one label: a currency and an amount. Their own labels are only read aloud. */
final class FusedGroup extends Layout
{
    protected string $view = 'duo::schemas.fused-group';

    private string|Closure|null $hint = null;

    private function __construct(private readonly string|Closure $label) {}

    public static function make(string|Closure $label): static
    {
        return new self($label);
    }

    public function hint(string|Closure|null $hint): static
    {
        $this->hint = $hint;

        return $this;
    }

    protected function props(): array
    {
        return ['label' => $this->evaluate($this->label), 'hint' => $this->evaluate($this->hint), 'columns' => $this->getColumns()];
    }
}
