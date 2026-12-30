<?php

declare(strict_types=1);

namespace Duo\Forms\Commands;

use Duo\Forms\Components\DatePicker;
use Duo\Forms\Components\DateTimePicker;
use Duo\Forms\Components\Select;
use Duo\Forms\Components\Textarea;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Components\TimePicker;
use Duo\Forms\Components\Toggle;
use Duo\Support\Models\ModelColumn;
use Duo\Support\Models\ModelTable;

/**
 * Lines of PHP for the fields of a form, from the model and its table in the database. A start, not the end. What has to
 * be filled in, how long it may be and what has to be unique comes from the database.
 */
final class Guess
{
    /** @var array<string, string> By the name of the field */
    private array $fields = [];

    /** @var array<string, true> */
    private array $imports = [];

    /** @param  string|null  $without  A relationship that the page fills in itself, such as "client" for the visits of one */
    public function __construct(ModelTable $table, ?string $without = null)
    {
        foreach ($table->getColumns() as $column) {
            if ($column->isDateOfRecord() || $column->kind === 'other' || ($without !== null && $column->relationship === $without)) {
                continue;
            }

            if ($column->name === 'password' && ($table->model->getCasts()['password'] ?? '') === 'hashed') {
                // Without a new one, the old one stays.
                $this->fields['password'] = "{$this->use(TextInput::class)}::make('password')->password()->minLength(8)\n                    ->required(fn (string \$operation): bool => \$operation === 'create')\n                    ->saved(fn (?string \$state): bool => filled(\$state)),";
            } elseif (! $column->isSecret && ! ($column->isPicture() && $column->isNullable)) {
                $this->fields[$column->name] = $this->describe($column).',';
            }
        }
    }

    /** @return list<string> */
    public function getFields(): array
    {
        return array_values($this->fields);
    }

    /** @return list<string> */
    public function getNames(): array
    {
        return array_keys($this->fields);
    }

    /** @return list<string> */
    public function getImports(): array
    {
        return array_keys($this->imports);
    }

    private function describe(ModelColumn $column): string
    {
        [$class, $settings] = match ($column->kind) {
            'yesNo' => [Toggle::class, in_array($column->default, ['1', 'true', 't'], true) ? '->default(true)' : ''],
            'enum' => [Select::class, "->options({$this->use((string) $column->enum)}::class)".($column->default === null ? '' : '->default('.var_export($column->default, true).')')],
            'related' => [Select::class, "->relationship('{$column->relationship}', '{$column->relatedTitle}')->searchable()"],
            'date' => [DatePicker::class, ''],
            'dateTime' => [DateTimePicker::class, ''],
            'time' => [TimePicker::class, ''],
            'integer' => [TextInput::class, '->integer()'.(is_numeric($column->default) ? "->default({$column->default})" : '')],
            'decimal' => [TextInput::class, '->numeric()'.(is_numeric($column->default) ? "->default({$column->default})" : '')],
            'longText' => [Textarea::class, ''],
            default => [TextInput::class, match (true) {
                preg_match('/(^|_)e?mail$/', $column->name) === 1 => '->email()',
                preg_match('/(^|_)(phone|tel|telephone|mobile)$/', $column->name) === 1 => '->tel()',
                preg_match('/(^|_)(url|website|link)$/', $column->name) === 1 => '->url()',
                default => '',
            }.'->maxLength('.($column->length ?? 255).')'.($column->default === null ? '' : '->default('.var_export($column->default, true).')')],
        };

        // An empty yes or no is a no.
        $required = $column->isNullable || $column->kind === 'yesNo' ? '' : '->required()';
        $wide = $column->kind === 'longText' ? '->columnSpanFull()' : '';

        return "{$this->use($class)}::make('{$column->name}'){$settings}{$required}".($column->isUnique ? '->unique()' : '').$wide;
    }

    private function use(string $class): string
    {
        $this->imports[$class] = true;

        return class_basename($class);
    }
}
