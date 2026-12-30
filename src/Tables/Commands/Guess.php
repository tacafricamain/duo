<?php

declare(strict_types=1);

namespace Duo\Tables\Commands;

use Duo\Support\Models\ModelColumn;
use Duo\Support\Models\ModelTable;
use Duo\Tables\Columns\IconColumn;
use Duo\Tables\Columns\ImageColumn;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\Filters\TrashedFilter;
use Duo\Tables\Filters\YesNoFilter;

/**
 * Lines of PHP for the columns and filters of a table, from the model and its table in the database. A start, not the end:
 * passwords, tokens, JSON and whatever the model hides are left out.
 */
final class Guess
{
    /** @var list<string> */
    private array $columns = [];

    /** @var list<string> */
    private array $filters = [];

    /** @var array<string, true> */
    private array $imports = [];

    /** @param  string|null  $without  A relationship that is the same for the whole list, such as "client" for the visits of one */
    public function __construct(ModelTable $table, ?string $without = null)
    {
        foreach ($table->getColumns() as $column) {
            $column->isSecret || $column->kind === 'other' || ($without !== null && $column->relationship === $without) || $this->add($column);
        }

        if ($table->softDeletes()) {
            $this->filters[] = $this->use(TrashedFilter::class).'::make(),';
        }
    }

    /** @return list<string> */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /** @return list<string> */
    public function getFilters(): array
    {
        return $this->filters;
    }

    /** @return list<string> */
    public function getImports(): array
    {
        return array_keys($this->imports);
    }

    private function add(ModelColumn $column): void
    {
        if ($column->isPicture()) {
            $this->column(ImageColumn::class, $column->name);

            return;
        }

        if ($column->kind === 'yesNo') {
            $this->column(IconColumn::class, $column->name, '->boolean()');
            $this->filters[] = $this->use(YesNoFilter::class)."::make('{$column->name}'),";

            return;
        }

        if ($column->kind === 'enum') {
            $this->filters[] = $this->use(SelectFilter::class)."::make('{$column->name}')->options({$this->use((string) $column->enum)}::class),";
        } elseif ($column->kind === 'related') {
            $this->filters[] = $this->use(SelectFilter::class)."::make('{$column->relationship}')->relationship(title: '{$column->relatedTitle}')->searchable(),";
        }

        $this->column(TextColumn::class, $column->kind === 'related' ? "{$column->relationship}.{$column->relatedTitle}" : $column->name, match (true) {
            $column->isDateOfRecord() => '->dateTime()->sortable()->toggleable(hidden: true)',
            $column->kind === 'enum' => '->chip()->sortable()',
            $column->kind === 'date' => '->date()->sortable()',
            $column->kind === 'dateTime' => '->dateTime()->sortable()',
            $column->kind === 'time' => '->time()->sortable()',
            $column->kind === 'integer', $column->kind === 'decimal' => '->number()->sortable()',
            $column->kind === 'longText' && ! $column->isTitle() => '->searchable()->limit()->toggleable(hidden: true)',
            default => '->searchable()->sortable()',
        });
    }

    /** @param  class-string  $class */
    private function column(string $class, string $name, string $settings = ''): void
    {
        $this->columns[] = "{$this->use($class)}::make('{$name}'){$settings},";
    }

    private function use(string $class): string
    {
        $this->imports[$class] = true;

        return class_basename($class);
    }
}
