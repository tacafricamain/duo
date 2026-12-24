<?php

declare(strict_types=1);

namespace Duo\Prototypes\Tables\View;

use Duo\Prototypes\Actions\ActionView;

/**
 * Everything a screen needs to draw a table, and nothing the user may not see.
 *
 * The default view and a hand-written view both get this object and only this object.
 */
final readonly class TableView
{
    /**
     * @param  array<string, ColumnView>  $columns  visible columns only
     * @param  list<RowView>  $rows
     * @param  list<FilterView>  $filters
     * @param  list<ActionView>  $actions  header actions this user may run
     */
    public function __construct(
        public string $heading,
        public array $columns,
        public array $rows,
        public array $filters,
        public array $actions,
        public string $search,
        public int $total,
        public int $page,
        public int $lastPage,
        public int $from,
        public int $to,
    ) {}

    public function shows(string $column): bool
    {
        return isset($this->columns[$column]);
    }
}
