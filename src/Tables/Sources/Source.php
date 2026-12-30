<?php

declare(strict_types=1);

namespace Duo\Tables\Sources;

use Closure;
use Duo\Tables\Columns\Column;
use Duo\Tables\Group;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Where the records of a table come from. */
interface Source
{
    /** An empty one, to know what kind they are. */
    public function getModel(): Model;

    /** @return Paginator<array-key, Model>|CursorPaginator<array-key, Model>|Collection<int, Model> */
    public function getRecords(Criteria $criteria): Paginator|CursorPaginator|Collection;

    /** One of the records that this table can show, whatever the search and the filters are. */
    public function find(string $key): ?Model;

    public function count(Criteria $criteria): int;

    /**
     * Goes through many records without having all of them in memory.
     *
     * @param  Criteria|list<string>  $which  All that match, or those with these keys
     * @param  Closure(Collection<int, Model>): mixed  $each
     */
    public function chunk(Criteria|array $which, int $size, Closure $each): void;

    /**
     * What columns add up to.
     *
     * @param  list<Column>  $columns
     * @param  list<Model>|null  $groups  A record of each group, or null for everything together
     * @return array<string, array<string, array<int, array<string, mixed>>>> By group ("" without one), by column, and by the number of the summary
     */
    public function summarize(Criteria $criteria, array $columns, ?Group $group = null, ?array $groups = null): array;

    /**
     * Puts records in a new order.
     *
     * @param  list<string>  $keys  In their new order
     */
    public function reorder(string $column, array $keys): void;
}
