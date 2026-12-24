<?php

declare(strict_types=1);

namespace Duo\Prototypes\Tables;

use Closure;
use Duo\Prototypes\Actions\Action;
use Duo\Prototypes\Actions\ActionView;
use Duo\Prototypes\Tables\View\ColumnView;
use Duo\Prototypes\Tables\View\FilterView;
use Duo\Prototypes\Tables\View\RowView;
use Duo\Prototypes\Tables\View\TableView;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Prototype 0.9: the engine. Knows nothing about Livewire or Blade.
 *
 * @template TModel of Model
 */
final class Table
{
    /** @var list<Column> */
    private array $columns = [];

    /** @var list<Filter> */
    private array $filters = [];

    /** @var list<Action> */
    private array $rowActions = [];

    /** @var list<Action> */
    private array $headerActions = [];

    private int $perPage = 50;

    private bool $exposeRecords = false;

    /** @param Closure(): Builder<TModel> $query always the scoped query */
    private function __construct(
        private readonly string $heading,
        private readonly Closure $query,
    ) {}

    /**
     * @template TFor of Model
     *
     * @param  Closure(): Builder<TFor>  $query
     * @return self<TFor>
     */
    public static function make(string $heading, Closure $query): self
    {
        return new self($heading, $query);
    }

    /**
     * @param  list<Column>  $columns
     * @return $this
     */
    public function columns(array $columns): self
    {
        $this->columns = $columns;

        return $this;
    }

    /**
     * @param  list<Filter>  $filters
     * @return $this
     */
    public function filters(array $filters): self
    {
        $this->filters = $filters;

        return $this;
    }

    /**
     * @param  list<Action>  $actions
     * @return $this
     */
    public function rowActions(array $actions): self
    {
        $this->rowActions = $actions;

        return $this;
    }

    /**
     * @param  list<Action>  $actions
     * @return $this
     */
    public function headerActions(array $actions): self
    {
        $this->headerActions = $actions;

        return $this;
    }

    /** @return $this */
    public function perPage(int $perPage): self
    {
        $this->perPage = $perPage;

        return $this;
    }

    /**
     * Gives views the whole model. Off by default, because a model carries what hidden columns hide.
     *
     * @return $this
     */
    public function exposeRecords(): self
    {
        $this->exposeRecords = true;

        return $this;
    }

    public function findAction(string $name): ?Action
    {
        foreach ([...$this->headerActions, ...$this->rowActions] as $action) {
            if ($action->name === $name) {
                return $action;
            }
        }

        return null;
    }

    /** A record is only ever found through the scoped query. */
    public function findRecord(string $key): Model
    {
        return $this->newQuery()->findOrFail($key);
    }

    public function canSortBy(string $column): bool
    {
        foreach ($this->columns as $candidate) {
            if ($candidate->name === $column) {
                return $candidate->isSortable && $candidate->isVisible();
            }
        }

        return false;
    }

    public function view(TableState $state): TableView
    {
        $columns = array_values(array_filter($this->columns, fn (Column $column): bool => $column->isVisible()));
        $query = $this->newQuery();
        $direction = $state->direction === 'desc' ? 'desc' : 'asc';
        $sort = $this->canSortBy($state->sort) ? $state->sort : null;

        $this->applySearch($query, $columns, trim($state->search));
        $filters = $this->applyFilters($query, $state->filters);

        if ($sort !== null) {
            $this->applySort($query, $sort, $direction);
        }

        // A stable last sort, so a record never appears on two pages.
        $query->orderBy($query->getModel()->getQualifiedKeyName());
        $query->with(array_values(array_unique(array_filter(array_map(fn (Column $column): ?string => $column->relation(), $columns)))));

        $page = $query->paginate($this->perPage, page: max(1, $state->page));

        if ($page->isEmpty() && $page->lastPage() < $page->currentPage()) {
            $page = $query->paginate($this->perPage, page: $page->lastPage());
        }

        return new TableView(
            heading: $this->heading,
            columns: $this->columnViews($columns, $sort, $direction),
            rows: $this->rows($page->items(), $columns),
            filters: $filters,
            actions: $this->allowed($this->headerActions, null),
            search: $state->search,
            total: $page->total(),
            page: $page->currentPage(),
            lastPage: $page->lastPage(),
            from: (int) $page->firstItem(),
            to: (int) $page->lastItem(),
        );
    }

    /** @return Builder<TModel> */
    private function newQuery(): Builder
    {
        return ($this->query)();
    }

    /**
     * @param  Builder<TModel>  $query
     * @param  list<Column>  $columns  only visible ones: searching a hidden column would reveal its values
     */
    private function applySearch(Builder $query, array $columns, string $search): void
    {
        $columns = array_filter($columns, fn (Column $column): bool => $column->isSearchable);

        if ($search === '' || $columns === []) {
            return;
        }

        $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $query->where(function (Builder $query) use ($columns, $term): void {
            foreach ($columns as $column) {
                $relation = $column->relation();
                $attribute = str($column->name)->afterLast('.')->toString();
                $matches = function (Builder $query) use ($attribute, $term): void {
                    $wrapped = $query->getGrammar()->wrap($query->qualifyColumn($attribute));
                    $like = $query->getModel()->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like'; // PostgreSQL's like is case-sensitive.
                    $query->whereRaw("{$wrapped} {$like} ? escape '!'", [$term]);
                };

                $relation === null ? $query->orWhere($matches) : $query->orWhereHas($relation, $matches);
            }
        });
    }

    /**
     * @param  Builder<TModel>  $query
     * @param  array<array-key, mixed>  $values
     * @return list<FilterView>
     */
    private function applyFilters(Builder $query, array $values): array
    {
        $views = [];

        foreach ($this->filters as $filter) {
            $value = $values[$filter->name] ?? null;
            $value = $filter->accepts($value) ? $value : null;

            if ($value !== null) {
                $query->where($query->qualifyColumn($filter->name), $value);
            }

            $views[] = new FilterView($filter->name, $filter->label(), $filter->options, $value);
        }

        return $views;
    }

    /**
     * @param  Builder<TModel>  $query
     * @param  'asc'|'desc'  $direction
     */
    private function applySort(Builder $query, string $column, string $direction): void
    {
        if (! str_contains($column, '.')) {
            $query->orderBy($query->qualifyColumn($column), $direction);

            return;
        }

        [$name, $attribute] = explode('.', $column, 2);
        $relation = $query->getModel()->{$name}();
        assert($relation instanceof BelongsTo);

        $query->orderBy(
            $relation->getRelated()->newQuery()
                ->select($attribute)
                ->whereColumn($relation->getQualifiedOwnerKeyName(), $relation->getQualifiedForeignKeyName())
                ->limit(1),
            $direction,
        );
    }

    /**
     * @param  list<Column>  $columns
     * @return array<string, ColumnView>
     */
    private function columnViews(array $columns, ?string $sort, string $direction): array
    {
        $views = [];

        foreach ($columns as $column) {
            $views[$column->name] = new ColumnView(
                name: $column->name,
                label: $column->getLabel(),
                sortable: $column->isSortable,
                sorted: $column->name === $sort ? ($direction === 'asc' ? 'ascending' : 'descending') : null,
                role: $column->role,
            );
        }

        return $views;
    }

    /**
     * @param  array<int, Model>  $records
     * @param  list<Column>  $columns
     * @return list<RowView>
     */
    private function rows(array $records, array $columns): array
    {
        $defined = array_fill_keys(array_map(fn (Column $column): string => $column->name, $this->columns), true);
        $rows = [];

        foreach ($records as $record) {
            $cells = [];

            foreach ($columns as $column) {
                $cells[$column->name] = $column->render($record);
            }

            $rows[] = new RowView(
                key: (string) $record->getKey(),
                cells: $cells,
                defined: $defined,
                actions: $this->allowed($this->rowActions, $record),
                record: $this->exposeRecords ? $record : null,
            );
        }

        return $rows;
    }

    /**
     * @param  list<Action>  $actions
     * @return list<ActionView>
     */
    private function allowed(array $actions, ?Model $record): array
    {
        $views = [];

        foreach ($actions as $action) {
            if ($action->isAllowed($record)) {
                $views[] = $action->view($record === null ? null : (string) $record->getKey());
            }
        }

        return $views;
    }
}
