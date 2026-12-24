<?php

declare(strict_types=1);

namespace Duo\Prototypes\Tables;

use Duo\Prototypes\Actions\Action;
use Duo\Prototypes\Actions\HasDialogs;
use Duo\Prototypes\Tables\View\TableView;
use Illuminate\Database\Eloquent\Model;

/**
 * Connects the engine to a Livewire component. The component picks the view.
 */
trait HasTable
{
    use HasDialogs;

    public string $search = '';

    public string $sort = '';

    public string $direction = 'asc';

    /** @var array<array-key, mixed> */
    public array $filters = [];

    public int $page = 1;

    /** @var Table<covariant Model>|null */
    private ?Table $tableDefinition = null;

    private ?TableView $tableView = null;

    /** @return Table<covariant Model> */
    abstract protected function table(): Table;

    public function sortBy(string $column): void
    {
        if (! $this->getTable()->canSortBy($column)) {
            return;
        }

        $this->direction = $this->sort === $column && $this->direction === 'asc' ? 'desc' : 'asc';
        $this->sort = $column;
        $this->page = 1;
    }

    public function goToPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedFilters(): void
    {
        $this->page = 1;
    }

    /** Protected, so the browser can't call it. Views reach it through $this. */
    protected function tableView(): TableView
    {
        return $this->tableView ??= $this->getTable()->view(new TableState(
            search: $this->search,
            sort: $this->sort,
            direction: $this->direction,
            filters: $this->filters,
            page: $this->page,
        ));
    }

    protected function findRootAction(string $name): ?Action
    {
        return $this->getTable()->findAction($name);
    }

    protected function findDialogRecord(string $key): Model
    {
        return $this->getTable()->findRecord($key);
    }

    /** The data changed: draw the table again, along with whatever island was being drawn already. */
    protected function dialogsFinished(): void
    {
        $this->tableView = null;
        $this->renderIsland('table');
    }

    /** @return Table<covariant Model> */
    private function getTable(): Table
    {
        return $this->tableDefinition ??= $this->table();
    }
}
