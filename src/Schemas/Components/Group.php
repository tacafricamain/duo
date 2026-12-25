<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

/** Holds others without a look of its own, so that they share a condition, a place in the columns or a relationship. */
final class Group extends Layout
{
    protected string $view = 'duo::schemas.grid';

    public static function make(): static
    {
        return new self;
    }

    protected function props(): array
    {
        return ['columns' => $this->getColumns()];
    }
}
