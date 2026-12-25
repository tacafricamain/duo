<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

/** Columns: `Grid::make(2)`, or `Grid::make(['md' => 2, 'xl' => 4])`. */
final class Grid extends Layout
{
    protected string $view = 'duo::schemas.grid';

    /** @param  int|array<string, int>  $columns */
    public static function make(int|array $columns = 2): static
    {
        return (new self)->columns($columns);
    }

    protected function props(): array
    {
        return ['columns' => $this->getColumns()];
    }
}
