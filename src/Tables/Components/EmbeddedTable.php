<?php

declare(strict_types=1);

namespace Duo\Tables\Components;

use Duo\Schemas\Components\Component;
use Duo\Tables\Table;
use Duo\Tables\WithTables;
use LogicException;

/** A table of the page among other components, such as in a tab. The page describes it: `protected function table(Table $table): Table`. */
final class EmbeddedTable extends Component
{
    protected string $view = 'duo::tables.embedded';

    private function __construct(private readonly string $table) {}

    /** @param  string  $table  The name of the method that describes it */
    public static function make(string $table = 'table'): static
    {
        return new self($table);
    }

    protected function props(): array
    {
        // A function, so that the table is only made when it is printed.
        return ['name' => $this->table, 'draw' => $this->getTable(...)];
    }

    private function getTable(): Table
    {
        $livewire = $this->getSchema()->getLivewire();

        if ($livewire === null || ! in_array(WithTables::class, class_uses_recursive($livewire), true)) {
            throw new LogicException('Duo: EmbeddedTable::make() needs a Livewire component with `use '.WithTables::class.';`.');
        }

        /** @var Table|null $table */
        $table = $livewire->getTable($this->table); // @phpstan-ignore method.notFound

        return $table ?? throw new LogicException('Duo: '.$livewire::class." has no table \"{$this->table}\". Add `protected function {$this->table}(Table \$table): Table`.");
    }
}
