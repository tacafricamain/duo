<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

/** Columns beside each other with one heading above all of them. */
final class ColumnGroup
{
    /** @param  list<Column|null|false>  $columns */
    private function __construct(private readonly string $label, private readonly array $columns) {}

    /** @param  list<Column|null|false>  $columns */
    public static function make(string $label, array $columns): self
    {
        return new self($label, $columns);
    }

    /** @return list<Column> */
    public function getColumns(): array
    {
        return array_map(fn (Column $column): Column => $column->inGroup($this->label), array_values(array_filter($this->columns)));
    }
}
