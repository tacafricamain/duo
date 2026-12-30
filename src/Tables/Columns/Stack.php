<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use Duo\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Several columns in one cell: below each other, or beside each other. */
final class Stack extends Column
{
    /** @var list<Column> */
    private array $columns = [];

    private bool $isBeside = false;

    /** @param  string|list<Column>  $columns  A list of columns. With a name, use columns() for them */
    public static function make(string|array $columns): static
    {
        return is_string($columns) ? new self($columns) : (new self('stack_'.str_replace('.', '_', ($columns[0] ?? null)?->getName() ?? 'empty')))->columns($columns);
    }

    /** @param  list<Column>  $columns */
    public function columns(array $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    /** Beside each other, instead of below each other. */
    public function beside(bool $isBeside = true): static
    {
        $this->isBeside = $isBeside;

        return $this;
    }

    public function attachTo(Table $table): void
    {
        parent::attachTo($table);

        foreach ($this->columns as $column) {
            $column->attachTo($table);
        }
    }

    public function getColumns(): array
    {
        return array_merge(...array_map(fn (Column $column): array => $column->isVisible() ? $column->getColumns() : [], $this->columns));
    }

    public function getLabel(): string
    {
        $first = $this->getColumns()[0] ?? null;

        return $first?->getLabel() ?? parent::getLabel();
    }

    public function isVisible(): bool
    {
        return parent::isVisible() && $this->getColumns() !== [];
    }

    public function isText(): bool
    {
        return true;
    }

    /**
     * What is inside is prepared by itself.
     *
     * @param  Builder<Model>  $query
     */
    public function prepare(Builder $query): void {}

    public function getState(Model $record): mixed
    {
        return true;
    }

    public function getPlainText(Model $record): string
    {
        return ($this->getColumns()[0] ?? null)?->getPlainText($record) ?? '';
    }

    protected function hasControls(): bool
    {
        return false;
    }

    /** Only the first one is in the link over the row, so that the others can have links of their own. */
    public function toCell(Model $record, ?string $link = null, string $linkEnd = '</a>'): string
    {
        $html = '';

        foreach ($this->getColumns() as $index => $column) {
            $html .= '<div>'.$column->toCell($record, $index === 0 ? $link : null, $linkEnd).'</div>';
        }

        return '<div class="duo-cell-stack'.($this->isBeside ? ' is-beside' : '')."\">{$html}</div>";
    }

    protected function draw(mixed $state, Model $record): string
    {
        return $this->toCell($record);
    }
}
