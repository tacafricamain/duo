<?php

declare(strict_types=1);

namespace Duo\Tables\Filters;

use BackedEnum;
use Closure;
use Duo\Tables\Sources\DatabaseColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A filter that knows what to do, because it is about one column. */
abstract class ColumnFilter extends Filter
{
    private ?string $column = null;

    /** The column of the database, if that isn't the name of the filter. "doctor.field" is one of a relationship. */
    public function column(string $column): static
    {
        $this->column = $column;

        return $this;
    }

    public function getColumn(): string
    {
        return $this->column ?? $this->getName();
    }

    /**
     * @param  Builder<Model>  $query
     * @param  Closure(Builder<Model>, string): mixed  $where  Gets the query of the table that the column is in, and its full name
     */
    protected function where(Builder $query, Closure $where): void
    {
        DatabaseColumn::where($query, $this->getColumn(), $where);
    }

    /** The value in a record that doesn't come from a database. */
    protected function valueOf(Model $record): mixed
    {
        $value = data_get($record, $this->getColumn());

        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
