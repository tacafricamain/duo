<?php

declare(strict_types=1);

namespace Duo\Tables\Sources;

use Closure;
use Duo\Tables\Columns\Column;
use Duo\Tables\Group;
use Duo\Tables\PageMode;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Database\Query\Expression as Raw;
use Illuminate\Support\Collection;
use LogicException;

/** Records from the app's database: of a model, or of a relationship of one record. */
final class EloquentSource implements Source
{
    /** @var Builder<Model>|Relation<Model, Model, mixed>|null */
    private Builder|Relation|null $made = null;

    /**
     * @param  class-string<Model>|Builder<Model>|Relation<Model, Model, mixed>|Closure  $from
     * @param  Closure(Builder<Model>): mixed  $modify  Changes every query, whatever it is for
     * @param  Closure(Builder<Model>): mixed|null  $defaultSort  Used if nobody chose an order
     * @param  bool  $findsDeleted  Whether the table can show deleted records
     */
    public function __construct(
        private readonly string|Builder|Relation|Closure $from,
        private readonly Closure $modify,
        private readonly ?Closure $defaultSort,
        private readonly bool $findsDeleted,
    ) {}

    /** @return Builder<Model>|Relation<Model, Model, mixed> */
    private function newQuery(): Builder|Relation
    {
        if ($this->made === null) {
            $from = $this->from instanceof Closure ? ($this->from)() : $this->from;
            $from = is_string($from) ? $from::query() : $from;

            if (! $from instanceof Builder && ! $from instanceof Relation) {
                throw new LogicException('Duo: the query() of a table has to be a model, a query or a relationship, and it is '.get_debug_type($from).'.');
            }

            ($this->modify)(self::builder($from));
            $this->made = $from;
        }

        return clone $this->made;
    }

    /**
     * Conditions on this one are also in the relationship.
     *
     * @param  Builder<Model>|Relation<Model, Model, mixed>  $query
     * @return Builder<Model>
     */
    private static function builder(Builder|Relation $query): Builder
    {
        return $query instanceof Relation ? $query->getQuery() : $query;
    }

    public function getModel(): Model
    {
        $this->made ?? $this->newQuery();

        /** @var Builder<Model>|Relation<Model, Model, mixed> $made */
        $made = $this->made;

        return self::builder($made)->getModel();
    }

    /**
     * All that match, without an order.
     *
     * @return Builder<Model>|Relation<Model, Model, mixed>
     */
    private function matching(Criteria $criteria): Builder|Relation
    {
        $query = $this->newQuery();
        $builder = self::builder($query);

        foreach ($criteria->words as $word) {
            $builder->where(fn (Builder $query) => array_map(fn (Column $column) => $column->search($query, $word), $criteria->searched));
        }

        foreach ($criteria->finds as [$column, $words]) {
            foreach ($words as $word) {
                $builder->where(fn (Builder $query) => $column->search($query, $word));
            }
        }

        if ($criteria->tab !== null) {
            (fn (): mixed => $this->callScope(fn (Builder $query) => $criteria->tab->apply($query)))->call($builder);
        }

        foreach ($criteria->filters as [$filter, $state]) {
            // As Laravel does for scopes: an "or" in one filter doesn't undo the others.
            (fn (): mixed => $this->callScope(fn (Builder $query) => $filter->apply($query, $state)))->call($builder);
        }

        return $query;
    }

    public function getRecords(Criteria $criteria): Paginator|CursorPaginator|Collection
    {
        $query = $this->matching($criteria);
        $builder = self::builder($query);

        foreach ($criteria->columns as $column) {
            $column->prepare($builder);
        }

        $this->order($builder, $criteria);
        $perPage = $criteria->perPage ?? 0;

        if ($criteria->mode === PageMode::Numbered && $perPage > 0) {
            $pages = $query->paginate($perPage, page: $criteria->page);

            // Someone deleted the last record of the last page, for example.
            return $pages->isEmpty() && $criteria->page > 1 ? $query->paginate($perPage, page: $pages->lastPage(), total: $pages->total()) : $pages;
        }

        return match ($perPage > 0 ? $criteria->mode : PageMode::None) {
            PageMode::Simple => $query->simplePaginate($perPage, page: $criteria->page),
            PageMode::Cursor => CursorPages::get($query, $perPage, $criteria->cursor),
            default => $query->get()->toBase()->values(),
        };
    }

    /** @param  Builder<Model>  $query */
    private function order(Builder $query, Criteria $criteria): void
    {
        $base = $query->getQuery();
        $given = $base->orders ?? [];

        if ($criteria->group !== null || $criteria->sort !== null || $criteria->order !== null || $this->defaultSort !== null) {
            $query->reorder();
        }

        if ($criteria->group !== null) {
            $query->orderBy($criteria->group[0]->getExpression($query), $criteria->group[1]);
        }

        match (true) {
            $criteria->order !== null => $query->orderBy($this->getOrderName($criteria->order)),
            $criteria->sort !== null => $criteria->sort[0]->sort($query, $criteria->sort[1]),
            $this->defaultSort !== null => ($this->defaultSort)($query),
            // The order that the query came with, after the group.
            $criteria->group !== null => $base->orders = [...$base->orders ?? [], ...$given],
            default => null,
        };

        // Records with the same value would otherwise come in any order, and some would be on two pages and others on none.
        $key = $query->getModel()->getQualifiedKeyName();
        $names = array_map(fn (mixed $order): mixed => is_array($order) ? $order['column'] ?? null : null, $base->orders ?? []);

        if ($base->groups === null && $base->distinct === false && ! in_array($key, $names, true) && ! in_array($query->getModel()->getKeyName(), $names, true)) {
            $query->orderBy($key, ($criteria->sort[1] ?? 'asc'));
        }

        if ($criteria->mode === PageMode::Cursor && array_filter($base->orders ?? [], fn (mixed $order): bool => ! is_array($order) || ! is_string($order['column'] ?? null) || DatabaseColumn::isAlias($query, $order['column'])) !== []) {
            throw new LogicException('Duo: a table with PageMode::Cursor can only be sorted by its own columns. Take ->sortable() off the columns of relationships, or use PageMode::Simple.');
        }
    }

    public function find(string $key): ?Model
    {
        $query = $this->newQuery();
        $builder = self::builder($query);

        if ($this->findsDeleted) {
            $builder->withoutGlobalScope(SoftDeletingScope::class);
        }

        $builder->whereKey($key);

        return $query->first();
    }

    public function count(Criteria $criteria): int
    {
        return $this->matching($criteria)->count();
    }

    public function chunk(Criteria|array $which, int $size, Closure $each): void
    {
        $key = $this->getModel()->getQualifiedKeyName();
        $alias = $this->getModel()->getKeyName();

        if ($which instanceof Criteria) {
            $query = $this->matching($which);
            self::builder($query)->reorder();
            // By key, so that records that no longer match halfway don't move the others to another page.
            $query->chunkById($size, fn (Collection $records): mixed => $each($records->toBase()->values()), $key, $alias);

            return;
        }

        foreach (array_chunk($which, max(1, $size)) as $keys) {
            $query = $this->newQuery();
            $builder = self::builder($query);
            $this->findsDeleted && $builder->withoutGlobalScope(SoftDeletingScope::class);
            $builder->whereKey($keys);

            if ($each($query->get()->toBase()->values()) === false) {
                return;
            }
        }
    }

    // --- Summaries

    public function summarize(Criteria $criteria, array $columns, ?Group $group = null, ?array $groups = null): array
    {
        $results = [];
        $functions = $groups === null ? [] : ['duo_group'];

        foreach ($columns as $at => $column) {
            foreach ($column->getSummaries() as $number => $summary) {
                foreach ($summary->getFunctions() as $function) {
                    $functions[] = [$at, $number, $function];
                }
            }
        }

        if (array_filter($functions, is_array(...)) !== []) {
            foreach ($this->ask($criteria, $columns, $functions, $group, $groups) as $key => $row) {
                foreach ($functions as $index => $function) {
                    if (is_array($function)) {
                        [$at, $number, $name] = $function;
                        $results[$key][$columns[$at]->getName()][$number][$name] = $row["duo_{$index}"] ?? null;
                    }
                }
            }
        }

        foreach ($columns as $at => $column) {
            foreach ($column->getSummaries() as $number => $summary) {
                if ($summary->needsOwnQuery()) {
                    foreach ($groups === null || $group === null ? [''] : array_map($group->getKey(...), $groups) as $key) {
                        $results[$key][$column->getName()][$number] = ['own' => $summary->work($this->ofGroup($criteria, $columns, $group, $groups === null ? null : $key), "duo_value_{$at}")];
                    }
                }
            }
        }

        return $results;
    }

    /**
     * All sums and counts in one query.
     *
     * @param  list<Column>  $columns
     * @param  list<string|array{int, int, string}>  $functions
     * @param  list<Model>|null  $groups
     * @return array<string, array<string, mixed>>
     */
    private function ask(Criteria $criteria, array $columns, array $functions, ?Group $group, ?array $groups): array
    {
        $query = $this->flat($criteria, $columns, $group);
        $grammar = $query->getGrammar();

        foreach ($functions as $index => $function) {
            is_array($function)
                ? $query->addSelect(new Raw("{$function[2]}({$grammar->wrap("duo_value_{$function[0]}")}) as {$grammar->wrap("duo_{$index}")}"))
                : $query->addSelect('duo_group');
        }

        if ($group === null || $groups === null) {
            return ['' => (array) $query->first()];
        }

        // Only the groups on this page. There can be thousands.
        $keys = array_values(array_unique(array_map($group->getKey(...), $groups)));
        $query->where(fn (Query $query) => $query->whereIn('duo_group', array_values(array_filter($keys, fn (string $key): bool => $key !== '')))
            ->when(in_array('', $keys, true), fn (Query $query) => $query->orWhereNull('duo_group')));
        $found = [];

        foreach ($query->groupBy('duo_group')->get() as $row) {
            $row = (array) $row;
            $key = $row['duo_group'] ?? '';
            $found[is_bool($key) ? (string) (int) $key : (string) $key] = $row;
        }

        return $found;
    }

    /** @param  list<Column>  $columns */
    private function ofGroup(Criteria $criteria, array $columns, ?Group $group, ?string $key): Query
    {
        $query = $this->flat($criteria, $columns, $key === null ? null : $group);

        return match ($key) {
            null => $query,
            '' => $query->whereNull('duo_group'),
            default => $query->where('duo_group', $key),
        };
    }

    /**
     * All matching records as a table of their own, in which every value has a name: also those of relationships.
     *
     * @param  list<Column>  $columns
     */
    private function flat(Criteria $criteria, array $columns, ?Group $group): Query
    {
        $query = self::builder($this->matching($criteria));
        $query->reorder()->setEagerLoads([]);
        $table = $query->getModel()->getTable();
        $query->getQuery()->columns === null && $query->select("{$table}.*");

        if ($group !== null) {
            DatabaseColumn::selectAs($query, $group->getExpression($query), 'duo_group');
        }

        foreach ($columns as $at => $column) {
            $column->selectValue($query, "duo_value_{$at}");
        }

        return $query->getQuery()->newQuery()->fromSub($query->toBase(), 'duo');
    }

    // --- Order

    /**
     * The order of a relationship can be in the table between the two.
     *
     * @return BelongsToMany<Model, Model>|null
     */
    private function getPivot(string $column): ?BelongsToMany
    {
        $query = $this->newQuery();

        return $query instanceof BelongsToMany && in_array($column, $query->getPivotColumns(), true) ? $query : null;
    }

    private function getOrderName(string $column): string
    {
        $pivot = $this->getPivot($column);

        return $pivot === null ? $this->getModel()->qualifyColumn($column) : "{$pivot->getTable()}.{$column}";
    }

    public function reorder(string $column, array $keys): void
    {
        $this->getModel()->getConnection()->transaction(function () use ($column, $keys): void {
            $pivot = $this->getPivot($column);
            $records = [];
            $this->chunk($keys, 500, function (Collection $found) use (&$records): void {
                foreach ($found as $record) {
                    $records[(string) $record->getKey()] = $record;
                }
            });

            $value = fn (Model $record): int => (int) ($pivot === null ? $record->getAttribute($column) : data_get($record, "{$pivot->getPivotAccessor()}.{$column}"));
            $known = array_values(array_intersect($keys, array_map(strval(...), array_keys($records))));
            // The same numbers as before, handed out again, so that records on other pages stay where they are.
            $numbers = array_map(fn (string $key): int => $value($records[$key]), $known);
            sort($numbers);

            // Unless some are the same, as when nobody put them in an order before.
            if (count(array_unique($numbers)) !== count($numbers)) {
                $this->number($column, $pivot);
                $this->reorder($column, $keys);

                return;
            }

            foreach ($known as $at => $key) {
                if ($value($records[$key]) !== $numbers[$at]) {
                    $pivot === null ? $records[$key]->forceFill([$column => $numbers[$at]])->save() : $pivot->updateExistingPivot($key, [$column => $numbers[$at]]);
                }
            }
        });
    }

    /**
     * Gives every record its own number, in the order they have now.
     *
     * @param  BelongsToMany<Model, Model>|null  $pivot
     */
    private function number(string $column, ?BelongsToMany $pivot): void
    {
        $keys = self::builder($this->newQuery())->reorder()->orderBy($this->getOrderName($column))->orderBy($this->getModel()->getQualifiedKeyName())->pluck($this->getModel()->getQualifiedKeyName());

        foreach ($keys as $at => $key) {
            $pivot === null ? $this->getModel()->newQueryWithoutScopes()->whereKey($key)->toBase()->update([$column => $at + 1]) : $pivot->updateExistingPivot($key, [$column => $at + 1]);
        }
    }
}
