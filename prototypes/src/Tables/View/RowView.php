<?php

declare(strict_types=1);

namespace Duo\Prototypes\Tables\View;

use Duo\Prototypes\Actions\ActionView;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use LogicException;

final readonly class RowView
{
    /**
     * @param  array<string, string>  $cells  escaped HTML by column name, visible columns only
     * @param  array<string, true>  $defined  every column the table defines, hidden ones included
     * @param  list<ActionView>  $actions  actions this user may run on this record
     * @param  Model|null  $record  only when the table opts in with exposeRecords()
     */
    public function __construct(
        public string $key,
        public array $cells,
        private array $defined,
        public array $actions,
        public ?Model $record,
    ) {}

    /** Safe to echo with {{ }}. Empty for a column this user may not see; an error for a name that doesn't exist. */
    public function cell(string $column): HtmlString
    {
        if (! isset($this->defined[$column])) {
            throw new LogicException("The table has no column named [{$column}].");
        }

        return new HtmlString($this->cells[$column] ?? '');
    }
}
