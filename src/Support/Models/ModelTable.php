<?php

declare(strict_types=1);

namespace Duo\Support\Models;

use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * What the database and the model say about a table, for the commands that write code.
 *
 * @internal
 */
final class ModelTable
{
    public const array TITLES = ['name', 'full_name', 'title', 'label'];

    /** @var list<ModelColumn>|null */
    private ?array $columns = null;

    public function __construct(public readonly Model $model) {}

    public function exists(): bool
    {
        return $this->model->getConnection()->getSchemaBuilder()->hasTable($this->model->getTable());
    }

    public function softDeletes(): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($this->model), true);
    }

    /**
     * All but the key. What a record is called comes first, because in the list on a phone that is its heading.
     *
     * @return list<ModelColumn>
     */
    public function getColumns(): array
    {
        if ($this->columns !== null) {
            return $this->columns;
        }

        if (! $this->exists()) {
            return $this->columns = [];
        }

        $schema = $this->model->getConnection()->getSchemaBuilder();
        $unique = array_merge(...array_map(fn (array $index): array => $index['unique'] && count($index['columns']) === 1 ? $index['columns'] : [], $schema->getIndexes($this->model->getTable())));
        $columns = [];

        foreach ($schema->getColumns($this->model->getTable()) as $column) {
            if ($column['name'] !== $this->model->getKeyName()) {
                $columns[] = $this->describe($column, in_array($column['name'], $unique, true));
            }
        }

        usort($columns, fn (ModelColumn $a, ModelColumn $b): int => $b->isTitle() <=> $a->isTitle());

        return $this->columns = $columns;
    }

    /** @param  array{name: string, type: string, type_name: string, nullable: bool, default: mixed, ...}  $column */
    private function describe(array $column, bool $isUnique): ModelColumn
    {
        $name = $column['name'];
        $cast = $this->model->getCasts()[$name] ?? '';
        // tinyint(1) is how MySQL and SQLite write yes or no.
        $type = strtolower($column['type'] === 'tinyint(1)' ? 'boolean' : $column['type_name']);
        $kind = match (true) {
            preg_match('/json|blob|binary|bytea/', $type) === 1, preg_match('/^(array|json|object|collection)\b|\\\\As[A-Z]/', $cast) === 1 => 'other',
            is_subclass_of($cast, BackedEnum::class) => 'enum',
            str_starts_with($cast, 'bool'), str_starts_with($type, 'bool') => 'yesNo',
            $type === 'date', str_ends_with($cast, 'date') => 'date',
            preg_match('/^(timestamp|datetime)/', $type) === 1, str_contains($cast, 'datetime') => 'dateTime',
            str_starts_with($type, 'time') => 'time',
            preg_match('/dec|num|float|double|real|money/', $type) === 1 => 'decimal',
            str_contains($type, 'int') => 'integer',
            str_contains($type, 'text') => 'longText',
            default => 'text',
        };
        $relationship = null;
        $title = null;

        if (str_ends_with($name, '_id')) {
            // Only what the model really has. The number itself means nothing to anyone.
            $found = Str::camel(substr($name, 0, -3));
            $related = $this->model->isRelation($found) ? $this->model->{$found}() : null;
            $relationship = $related instanceof BelongsTo ? $found : null;
            $title = $relationship === null ? null : self::titleOf($related->getRelated());
            $kind = $title === null ? 'other' : 'related';
        }

        return new ModelColumn(
            name: $name,
            kind: $kind,
            length: preg_match('/char[a-z ]*\((\d+)\)/i', $column['type'], $length) === 1 ? (int) $length[1] : null,
            isNullable: $column['nullable'],
            default: self::readDefault($column['default']),
            isUnique: $isUnique,
            isSecret: in_array($name, $this->model->getHidden(), true) || preg_match('/password|token|secret|recovery_codes/', $name) === 1 || str_starts_with($cast, 'encrypted') || $cast === 'hashed',
            enum: $kind === 'enum' ? $cast : null,
            relationship: $relationship,
            relatedTitle: $title,
        );
    }

    /** Databases write it as 'person', person or 'person'::character varying. Null if it isn't a plain value. */
    private static function readDefault(mixed $default): ?string
    {
        if (! is_scalar($default)) {
            return null;
        }

        $text = (string) preg_replace('/::[a-z ]+(\(\d+(,\d+)?\))?$/i', '', (string) $default);
        $text = preg_match("/^'(.*)'$/s", $text, $found) === 1 ? str_replace("''", "'", $found[1]) : $text;

        return $text === '' || strcasecmp($text, 'null') === 0 || preg_match('/[()]|^current_/i', $text) === 1 ? null : $text;
    }

    /** The first column of a model that says what a record is called. */
    public static function titleOf(Model $model): ?string
    {
        $names = array_column($model->getConnection()->getSchemaBuilder()->getColumns($model->getTable()), 'name');

        return array_find(self::TITLES, fn (string $title): bool => in_array($title, $names, true));
    }
}
