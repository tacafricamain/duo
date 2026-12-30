<?php

declare(strict_types=1);

namespace Duo\Tables\Views;

use Duo\Tables\Columns\Column;
use Duo\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use LogicException;

/**
 * One record, as a screen may see it: only what is in its cells.
 *
 * @template-covariant TModel of Model
 *
 * @property-read TModel $record
 */
final class RowView
{
    /**
     * @internal
     *
     * @param  Table<Model>  $table
     * @param  TableView<Model>  $view
     * @param  TModel  $model
     * @param  array<string, Column>  $columns  Those that are shown, by name
     */
    public function __construct(
        private readonly Table $table,
        private readonly TableView $view,
        private readonly Model $model,
        private readonly array $columns,
        public readonly string $key,
    ) {}

    /** What is in a cell, as HTML. Empty if the column is hidden for this user. */
    public function cell(string $column): HtmlString
    {
        return new HtmlString($this->draw($column));
    }

    /**
     * The same as plain text, for Duo's own view.
     *
     * @internal
     */
    public function draw(string $column, bool $isMain = false): string
    {
        $found = $this->columns[$column] ?? null;

        if ($found === null) {
            $this->view->checkColumn($column);

            return '';
        }

        [$link, $end] = $isMain ? $this->view->getRowLink($this->model) : [null, ''];

        return $found->toCell($this->model, $link, $end);
    }

    /** Where a click on the row leads. Null if that is nowhere, or a button of the row. */
    public function url(): ?string
    {
        return $this->view->getRowUrl($this->model);
    }

    /** The round photo, or the first letters. Null if the table has none. */
    public function avatar(): ?HtmlString
    {
        $html = $this->view->drawAvatar($this->model);

        return $html === null ? null : new HtmlString($html);
    }

    /** Buttons for what this user can do with this record. */
    public function actions(): HtmlString
    {
        return new HtmlString($this->view->drawRowActions($this->model));
    }

    /** What is behind the arrow. */
    public function details(): HtmlString
    {
        return new HtmlString($this->view->drawDetails($this->model));
    }

    public function title(): string
    {
        return $this->table->getRecordTitle($this->model);
    }

    public function isSelectable(): bool
    {
        return $this->table->isSelectable($this->model);
    }

    /** @return string|null primary, success, warning or error */
    public function tone(): ?string
    {
        return $this->table->getRowTone($this->model);
    }

    public function __get(string $name): mixed
    {
        if ($name === 'record' && $this->table->isExposingRecords()) {
            return $this->model;
        }

        throw new LogicException($name === 'record'
            ? "Duo: a view only gets what is in the cells: \$row->cell('name'). If it needs the whole record, add ->exposeRecords() to the table {$this->table->getName()}()."
            : "Duo: a row has no \${$name}. For what is in a column, use \$row->cell('{$name}').");
    }
}
