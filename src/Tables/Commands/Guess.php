<?php

declare(strict_types=1);

namespace Duo\Tables\Commands;

use BackedEnum;
use Duo\Tables\Columns\IconColumn;
use Duo\Tables\Columns\ImageColumn;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Filters\SelectFilter;
use Duo\Tables\Filters\TrashedFilter;
use Duo\Tables\Filters\YesNoFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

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

    /** @var array<class-string, true> */
    private array $imports = [];

    public function __construct(private readonly Model $model)
    {
        $types = $this->hasTable() ? $this->describeTable($model) : [];
        // What a record is called comes first. In the list on a phone that is its heading.
        $title = array_find(array_keys($types), $this->isTitle(...));

        foreach ($title === null ? $types : [$title => $types[$title], ...$types] as $name => $type) {
            $this->add($name, $type);
        }

        if (in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
            $this->filters[] = $this->use(TrashedFilter::class).'::make(),';
        }
    }

    public function hasTable(): bool
    {
        return $this->model->getConnection()->getSchemaBuilder()->hasTable($this->model->getTable());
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

    /** @return list<class-string> */
    public function getImports(): array
    {
        return array_keys($this->imports);
    }

    /** @return array<string, string> The type of each column. Databases call them differently */
    private function describeTable(Model $model): array
    {
        $types = [];

        foreach ($model->getConnection()->getSchemaBuilder()->getColumns($model->getTable()) as $column) {
            // tinyint(1) is how MySQL and SQLite write yes or no.
            $types[$column['name']] = strtolower($column['type'] === 'tinyint(1)' ? 'boolean' : $column['type_name']);
        }

        return $types;
    }

    private function add(string $name, string $type): void
    {
        $cast = $this->model->getCasts()[$name] ?? '';

        if ($name === $this->model->getKeyName() || $this->isSecret($name, $cast) || preg_match('/json|blob|binary|bytea/', $type) === 1 || preg_match('/^(array|json|object|collection)\b|\\\\As[A-Z]/', $cast) === 1) {
            return;
        }

        if (str_ends_with($name, '_id')) {
            $this->addRelated(Str::camel(substr($name, 0, -3)));

            return;
        }

        if (is_subclass_of($cast, BackedEnum::class)) {
            $this->column(TextColumn::class, $name, '->chip()->sortable()');
            $this->filters[] = $this->use(SelectFilter::class)."::make('{$name}')->options({$this->use($cast)}::class),";

            return;
        }

        if (str_starts_with($cast, 'bool') || str_starts_with($type, 'bool')) {
            $this->column(IconColumn::class, $name, '->boolean()');
            $this->filters[] = $this->use(YesNoFilter::class)."::make('{$name}'),";

            return;
        }

        if (preg_match('/(^|_)(avatar|photo|picture|image|logo)$/', $name) === 1) {
            $this->column(ImageColumn::class, $name);

            return;
        }

        $this->column(TextColumn::class, $name, match (true) {
            in_array($name, ['created_at', 'updated_at', 'deleted_at'], true) => '->dateTime()->sortable()->toggleable(hidden: true)',
            $type === 'date' || str_ends_with($cast, 'date') => '->date()->sortable()',
            preg_match('/^(timestamp|datetime)/', $type) === 1 || str_contains($cast, 'datetime') => '->dateTime()->sortable()',
            str_starts_with($type, 'time') => '->time()->sortable()',
            preg_match('/int|dec|num|float|double|real|money/', $type) === 1 => '->number()->sortable()',
            str_contains($type, 'text') && ! $this->isTitle($name) => '->searchable()->limit()->toggleable(hidden: true)',
            default => '->searchable()->sortable()',
        });
    }

    private function addRelated(string $relationship): void
    {
        // Only what the model really has. The number itself means nothing to anyone.
        $related = $this->model->isRelation($relationship) ? $this->model->{$relationship}() : null;

        if (! $related instanceof BelongsTo) {
            return;
        }

        foreach (array_keys($this->describeTable($related->getRelated())) as $column) {
            if ($this->isTitle($column)) {
                $this->column(TextColumn::class, "{$relationship}.{$column}", '->searchable()->sortable()');
                $this->filters[] = $this->use(SelectFilter::class)."::make('{$relationship}')->relationship(title: '{$column}')->searchable(),";

                return;
            }
        }
    }

    private function isTitle(string $column): bool
    {
        return in_array($column, ['name', 'full_name', 'title', 'label'], true);
    }

    private function isSecret(string $name, string $cast): bool
    {
        return in_array($name, $this->model->getHidden(), true)
            || preg_match('/password|token|secret|recovery_codes/', $name) === 1
            || str_starts_with($cast, 'encrypted') || $cast === 'hashed';
    }

    /** @param  class-string  $class */
    private function column(string $class, string $name, string $settings = ''): void
    {
        $this->columns[] = "{$this->use($class)}::make('{$name}'){$settings},";
    }

    /** @param  class-string  $class */
    private function use(string $class): string
    {
        $this->imports[$class] = true;

        return class_basename($class);
    }
}
