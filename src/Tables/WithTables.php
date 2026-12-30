<?php

declare(strict_types=1);

namespace Duo\Tables;

use Duo\Actions\WithActions;
use Livewire\Exceptions\MethodNotFoundException;
use LogicException;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * For a Livewire component with tables. Each is a method that gets one and returns it, and can then be printed:
 *
 *     protected function table(Table $table): Table     {{ $this->table }}
 */
trait WithTables
{
    use WithActions;

    /** @var array<array-key, mixed> What people chose in each table: the search, the filters, the page and so on */
    public array $duoTables = [];

    /** @var array<string, Table> */
    protected array $duoTableObjects = [];

    public function getTable(string $name = 'table'): ?Table
    {
        if (isset($this->duoTableObjects[$name])) {
            return $this->duoTableObjects[$name];
        }

        if (! in_array($name, self::getTableMethods(), true)) {
            return null;
        }

        // Kept before it is defined, so that the definition itself can ask for it.
        $table = $this->duoTableObjects[$name] = new Table($this, $name);
        $defined = (new ReflectionMethod($this, $name))->invoke($this, $table);

        return $defined === $table ? $table : throw new LogicException('Duo: '.static::class."::{$name}() has to return the {$name} it gets.");
    }

    /** @return array<string, Table> */
    protected function getTables(): array
    {
        foreach (self::getTableMethods() as $name) {
            $this->getTable($name);
        }

        return $this->duoTableObjects;
    }

    /** @return list<string> */
    private static function getTableMethods(): array
    {
        /** @var array<class-string, list<string>> $known */
        static $known = [];

        return $known[static::class] ??= array_values(array_map(fn (ReflectionMethod $method): string => $method->getName(), array_filter(
            (new \ReflectionClass(static::class))->getMethods(),
            function (ReflectionMethod $method): bool {
                $type = ($method->getParameters()[0] ?? null)?->getType();
                $returns = $method->getReturnType();

                return $method->getNumberOfParameters() === 1 && ! $method->isStatic()
                    && $type instanceof ReflectionNamedType && $type->getName() === Table::class
                    && $returns instanceof ReflectionNamedType && $returns->getName() === Table::class;
            },
        )));
    }

    /** @internal */
    protected function getDuoTables(): Tables
    {
        $tables = $this->duoPlaces['tables'] ??= new Tables($this);

        return $tables instanceof Tables ? $tables : throw new LogicException('Duo: something else took the place of the tables.');
    }

    // --- Livewire's hooks

    public function bootWithTables(): void
    {
        $this->getDuoTables();
    }

    /** Runs after your own mount(), so that a table can be about something that was set there. */
    public function mountWithTables(): void
    {
        $this->getDuoTables()->start();
    }

    public function callWithTables(string $methodName): void
    {
        // The browser can call every public method, and these are only for PHP.
        if (in_array($methodName, ['getTable', 'callWithTables', ...self::getTableMethods()], true)) {
            throw new MethodNotFoundException($methodName);
        }
    }

    // --- What the browser can ask for

    /** Gets the records of a table that is deferred(), or looks for new ones. */
    public function loadDuoTable(string $table): void
    {
        $this->getDuoTables()->change($table, 'records', fn (Table $table) => $table->getState()->set('ready', true));
    }

    /** Someone took a filter away, or all of them. */
    public function clearDuoFilters(string $table, ?string $filter = null): void
    {
        $this->getDuoTables()->change($table, 'filters', fn (Table $table) => $table->clear($filter));
    }

    /** Someone pressed the button of a table with filtersOnButton(). */
    public function applyDuoFilters(string $table): void
    {
        $this->getDuoTables()->change($table, 'filters', fn (Table $table) => $table->applyDrafts());
    }

    /** Someone moved a record to another place on the page. */
    public function moveDuoRecord(string $table, ?string $key, int $position): void
    {
        // Without a key if the list changed while someone was dragging. Then they see the new list.
        $this->getDuoTables()->change($table, 'records', fn (Table $table) => $key === null ? null : $table->move($key, $position));
    }

    /** Someone moved a column. */
    public function moveDuoColumn(string $table, ?string $column, int $position): void
    {
        $this->getDuoTables()->change($table, 'order', fn (Table $table) => $column === null ? null : $table->moveColumn($column, $position));
    }

    /**
     * Someone changed a cell. Returns what is wrong with the new value, or null if it was saved.
     */
    public function saveDuoCell(string $table, string $key, string $column, mixed $value): ?string
    {
        $found = $this->getTables()[$table] ?? null;
        $editable = $found?->findEditableColumn($column);
        $record = $editable === null ? null : $found->find($key);

        $error = $editable === null || $record === null || ! $editable->canEdit($record) ? (string) __('duo::actions.gone') : $editable->save($record, $value);

        if ($error === null) {
            // Other cells and the sums below may depend on it.
            $this->getDuoTables()->change($table, 'records');
        } else {
            $this->skipRender();
        }

        return $error;
    }
}
