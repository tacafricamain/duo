<?php

declare(strict_types=1);

namespace Duo\Panels\Commands;

use Duo\Actions\DeleteAction;
use Duo\Actions\EditAction;
use Duo\Actions\ForceDeleteAction;
use Duo\Actions\RestoreAction;
use Duo\Actions\ViewAction;
use Duo\Forms\Commands\Guess as FormGuess;
use Duo\Forms\Components\TextInput;
use Duo\Forms\Form;
use Duo\Panels\Resources\Pages\CreateRecord;
use Duo\Panels\Resources\Pages\EditRecord;
use Duo\Panels\Resources\Pages\EditSingleRecord;
use Duo\Panels\Resources\Pages\ListRecords;
use Duo\Panels\Resources\Pages\ManageRecords;
use Duo\Panels\Resources\Pages\ViewRecord;
use Duo\Panels\Resources\Resource;
use Duo\Support\Models\ModelTable;
use Duo\Support\Symbol;
use Duo\Tables\Actions\DeleteBulkAction;
use Duo\Tables\Actions\ForceDeleteBulkAction;
use Duo\Tables\Actions\RestoreBulkAction;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Commands\Guess as TableGuess;
use Duo\Tables\Filters\TrashedFilter;
use Duo\Tables\Table;
use Illuminate\Support\Str;

/**
 * The PHP that make:duo-resource writes.
 *
 * @internal
 */
final class ResourceCode
{
    /** Pictures for the menu, by a part of the name of the model. */
    private const array ICONS = [
        'Group' => 'user|client|customer|patient|person|member|employee|contact|student|guest',
        'Stethoscope' => 'doctor|nurse|therapist', 'Event' => 'visit|appointment|booking|event|reservation|session', 'ShoppingCart' => 'order|cart',
        'ReceiptLong' => 'invoice|receipt|bill', 'Payments' => 'payment|transaction|subscription', 'Inventory2' => 'product|item|stock',
        'Category' => 'category|type|tag|label', 'Article' => 'post|article|page|news', 'Chat' => 'message|comment', 'Apartment' => 'company|branch|clinic|office|department',
        'School' => 'course|lesson|class', 'Settings' => 'setting', 'Storefront' => 'shop|store', 'Medication' => 'drug|medicine|medication',
    ];

    private readonly FormGuess $fields;

    private readonly TableGuess $columns;

    /** @param  class-string<\Duo\Panels\Resources\Resource>|null  $parent */
    public function __construct(
        private readonly ModelTable $table,
        private readonly bool $generates,
        private readonly bool $isSimple,
        private readonly bool $isSingular,
        private readonly bool $hasView,
        private readonly ?string $parent,
    ) {
        $without = $parent === null ? null : Str::camel(class_basename($parent::getModel()));
        $this->fields = new FormGuess($table, $without);
        $this->columns = new TableGuess($table, $without);
    }

    // --- The form

    /** @return list<string> */
    public function getFormImports(): array
    {
        return $this->generates && $this->fields->getFields() !== [] ? $this->fields->getImports() : [TextInput::class];
    }

    /** @return list<string> */
    public function getFields(): array
    {
        return $this->generates && $this->fields->getFields() !== [] ? $this->fields->getFields() : ["TextInput::make('{$this->guessTitle()}')->required(),"];
    }

    /** @return list<string> What a test fills in */
    public function getFieldNames(): array
    {
        return $this->generates && $this->fields->getFields() !== [] ? $this->fields->getNames() : [$this->guessTitle()];
    }

    /** The field that says best which record it is. */
    public function guessTitle(): string
    {
        $text = array_find($this->table->getColumns(), fn ($column): bool => $column->kind === 'text' && ! $column->isSecret);

        return $text->name ?? 'name';
    }

    // --- The table

    /** @return list<string> */
    public function getTableImports(): array
    {
        return [
            ...($this->generates && $this->columns->getColumns() !== [] ? $this->columns->getImports() : [TextColumn::class, ...($this->table->softDeletes() ? [TrashedFilter::class] : [])]),
            ...$this->getRowActions(), ...$this->getBulkActions(),
        ];
    }

    /** @return list<class-string> */
    private function getRowActions(): array
    {
        return [...($this->hasView ? [ViewAction::class] : []), EditAction::class, DeleteAction::class, ...($this->table->softDeletes() ? [RestoreAction::class, ForceDeleteAction::class] : [])];
    }

    /** @return list<class-string> */
    private function getBulkActions(): array
    {
        return [DeleteBulkAction::class, ...($this->table->softDeletes() ? [RestoreBulkAction::class, ForceDeleteBulkAction::class] : [])];
    }

    public function describeTable(string $indent): string
    {
        $columns = $this->generates && $this->columns->getColumns() !== [] ? $this->columns->getColumns() : ["TextColumn::make('{$this->guessTitle()}')->searchable()->sortable(),"];
        $filters = match (true) {
            $this->generates => $this->columns->getFilters(),
            $this->table->softDeletes() => ['TrashedFilter::make(),'],
            default => [],
        };
        /** @param list<class-string> $classes @return list<string> */
        $made = fn (array $classes): array => array_values(array_map(fn (string $class): string => class_basename($class).'::make(),', $classes));

        return implode("\n{$indent}", array_filter([
            self::call('columns', $columns, $indent),
            $filters === [] ? null : self::call('filters', $filters, $indent),
            self::call('rowActions', $made($this->getRowActions()), $indent),
            self::call('bulkActions', $made($this->getBulkActions()), $indent),
        ])).';';
    }

    /** @param  list<string>  $lines */
    public static function call(string $method, array $lines, string $indent): string
    {
        return "->{$method}([\n{$indent}    ".implode("\n{$indent}    ", $lines)."\n{$indent}])";
    }

    // --- The resource

    /** @return array<string, class-string> */
    public function getPages(): array
    {
        return match (true) {
            $this->isSingular => ['edit' => EditSingleRecord::class],
            $this->isSimple => ['list' => ManageRecords::class],
            default => ['list' => ListRecords::class, 'create' => CreateRecord::class, ...($this->hasView ? ['view' => ViewRecord::class] : []), 'edit' => EditRecord::class],
        };
    }

    public function describePages(): string
    {
        // What a resource has without saying so.
        if (! $this->isSingular && ! $this->isSimple && ! $this->hasView) {
            return '';
        }

        $lines = [];

        foreach ($this->getPages() as $name => $class) {
            $lines[] = "            '{$name}' => ".class_basename($class).'::class,';
        }

        return "\n    public static function getPages(): array\n    {\n        return [\n".implode("\n", $lines)."\n        ];\n    }\n";
    }

    public function describeSettings(string $model): string
    {
        $settings = [];

        if ($this->parent !== null) {
            $settings[] = 'protected static string $parent = '.class_basename($this->parent).'::class;';
            $settings[] = "protected static string \$relationship = '".Str::camel(Str::pluralStudly($model))."';";
        } else {
            $settings[] = "protected static Symbol \$icon = Symbol::{$this->guessIcon($model)};";
        }

        if ($this->table->softDeletes() && ! $this->isSingular && ! $this->isSimple) {
            $settings[] = "// Pages also open deleted records, to look at them or to restore them.\n    protected static bool \$findsDeleted = true;";
        }

        return "\n    ".implode("\n\n    ", $settings)."\n";
    }

    private function guessIcon(string $model): string
    {
        return array_find_key(self::ICONS, fn (string $names): bool => preg_match("/({$names})s?$/i", $model) === 1) ?? 'Description';
    }

    /**
     * @param  bool  $isSeparate  Whether the form and the table are in files of their own
     * @return list<string>
     */
    public function getImports(bool $isSeparate): array
    {
        return [
            Resource::class, Form::class, $this->table->model::class,
            ...($this->parent === null ? [Symbol::class] : []),
            ...($this->isSingular ? [] : [Table::class]),
            ...($this->describePages() === '' ? [] : array_values($this->getPages())),
            ...($isSeparate ? [] : [...$this->getFormImports(), ...($this->isSingular ? [] : $this->getTableImports())]),
        ];
    }
}
