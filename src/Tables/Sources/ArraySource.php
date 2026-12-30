<?php

declare(strict_types=1);

namespace Duo\Tables\Sources;

use BackedEnum;
use Closure;
use Duo\Support\Evaluator;
use Duo\Tables\ArrayRecord;
use Duo\Tables\Columns\Column;
use Duo\Tables\Group;
use Duo\Tables\PageMode;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\AbstractCursorPaginator;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use LogicException;

/**
 * Rows from an array, or from somewhere else such as an API. Duo searches, sorts and divides them into pages itself.
 *
 * A closure can do some of that instead, by asking for it: one that has $search as a parameter gets what people search
 * for, and Duo then leaves the searching to it. A closure that asks for $page returns a paginator.
 */
final class ArraySource implements Source
{
    /** @var array<string, array{array<string, true>, mixed}> What the closure returned, by what it was asked */
    private array $answers = [];

    /**
     * @param  iterable<array-key, mixed>|Closure  $rows
     * @param  string  $key  Which value of a row nobody else has. Without it, its place in the array
     */
    public function __construct(private readonly iterable|Closure $rows, private readonly string $key, private readonly ?Closure $finds) {}

    public function getModel(): Model
    {
        return new ArrayRecord;
    }

    /** @return array{array<string, true>, mixed} What the closure takes care of, and the rows */
    private function ask(Criteria $criteria): array
    {
        if (! $this->rows instanceof Closure) {
            return [[], $this->rows];
        }

        $filters = [];

        foreach ($criteria->filters as [$filter, $state]) {
            $filters[$filter->getName()] = $state;
        }

        $values = [
            'search' => $criteria->search,
            'sort' => $criteria->sort === null ? null : $criteria->sort[0]->getName(),
            'descending' => ($criteria->sort[1] ?? 'asc') === 'desc',
            'filters' => $filters,
            'tab' => $criteria->tab?->name,
            'page' => $criteria->page,
            'cursor' => $criteria->cursor,
            'perPage' => $criteria->perPage,
        ];
        $id = serialize($values);

        if (! isset($this->answers[$id])) {
            $asked = [];
            $given = [];

            foreach ($values as $name => $value) {
                $given[$name] = function () use ($name, $value, &$asked): mixed {
                    $asked[$name] = true;

                    return $value;
                };
            }

            $rows = Evaluator::run($this->rows, $given, [], 'records()');
            $this->answers[$id] = [$asked, $rows];
        }

        return $this->answers[$id];
    }

    /** @return Collection<int, Model> */
    private function wrap(mixed $rows): Collection
    {
        if (! is_iterable($rows)) {
            throw new LogicException('Duo: the records() of a table have to be a list of arrays, and got '.get_debug_type($rows).'.');
        }

        $records = [];

        foreach ($rows as $index => $row) {
            if (! $row instanceof Model) {
                $row = $row instanceof Arrayable ? $row->toArray() : (array) $row;
                $row = ArrayRecord::from($row, (string) ($row[$this->key] ?? $index), $this->key);
            }

            $records[] = $row;
        }

        return new Collection($records);
    }

    /** @return Collection<int, Model> All that match, in their order */
    private function matching(Criteria $criteria): Collection
    {
        [$asked, $rows] = $this->ask($criteria);
        $records = $this->wrap($rows instanceof AbstractPaginator || $rows instanceof AbstractCursorPaginator ? $rows->items() : $rows);

        if (! isset($asked['search'])) {
            foreach ($criteria->words as $word) {
                $records = $records->filter(fn (Model $record): bool => self::has($record, $criteria->searched, $word));
            }
        }

        foreach ($criteria->finds as [$column, $words]) {
            foreach ($words as $word) {
                $records = $records->filter(fn (Model $record): bool => self::has($record, [$column], $word));
            }
        }

        if (! isset($asked['filters'])) {
            foreach ($criteria->filters as [$filter, $state]) {
                $records = $records->filter(fn (Model $record): bool => $filter->keeps($record, $state));
            }
        }

        if ($criteria->tab !== null && ! isset($asked['tab'])) {
            $records = $records->filter($criteria->tab->keeps(...));
        }

        if ($criteria->sort !== null && ! isset($asked['sort'])) {
            [$column, $direction] = $criteria->sort;
            $records = $records->sort(fn (Model $a, Model $b): int => self::compare($column->getSortValue($a), $column->getSortValue($b)) * ($direction === 'desc' ? -1 : 1));
        }

        if ($criteria->group !== null) {
            [$group, $direction] = $criteria->group;
            $records = $records->sort(fn (Model $a, Model $b): int => self::compare($group->getKey($a), $group->getKey($b)) * ($direction === 'desc' ? -1 : 1));
        }

        return $records->values();
    }

    /** @param  list<Column>  $columns */
    private static function has(Model $record, array $columns, string $word): bool
    {
        foreach ($columns as $column) {
            if (Str::contains($column->getPlainText($record), $word, ignoreCase: true)) {
                return true;
            }
        }

        return false;
    }

    private static function compare(mixed $a, mixed $b): int
    {
        return is_string($a) && is_string($b) ? strnatcasecmp($a, $b) : $a <=> $b;
    }

    public function getRecords(Criteria $criteria): Paginator|CursorPaginator|Collection
    {
        [$asked, $rows] = $this->ask($criteria);

        if ($rows instanceof AbstractPaginator || $rows instanceof AbstractCursorPaginator) {
            /** @var Paginator<array-key, Model>|CursorPaginator<array-key, Model> */
            return $rows->setCollection($this->matching($criteria));
        }

        $records = $this->matching($criteria);

        if (isset($asked['page'])) {
            throw new LogicException('Duo: the closure in records() asks for the $page, so it has to return a paginator: new LengthAwarePaginator($rows, $total, $perPage, $page).');
        }

        if ($criteria->mode === PageMode::None || $criteria->perPage === null) {
            return $records;
        }

        $page = min($criteria->page, max(1, (int) ceil($records->count() / $criteria->perPage)));

        return new LengthAwarePaginator($records->forPage($page, $criteria->perPage)->values(), $records->count(), $criteria->perPage, $page);
    }

    public function find(string $key): ?Model
    {
        if ($this->finds !== null) {
            $row = Evaluator::run($this->finds, ['key' => fn (): string => $key], [], 'findRecordUsing()');

            return $row === null ? null : $this->wrap([$key => $row])->first();
        }

        // What is on the page now was asked for already.
        foreach ([...array_map(fn (array $answer): mixed => $answer[1], array_values($this->answers)), null] as $rows) {
            $rows ??= $this->ask(new Criteria)[1];
            $found = $this->wrap($rows instanceof AbstractPaginator || $rows instanceof AbstractCursorPaginator ? $rows->items() : $rows)
                ->first(fn (Model $record): bool => (string) $record->getKey() === $key);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    public function count(Criteria $criteria): int
    {
        $pages = $this->getRecords($criteria);

        return $pages instanceof LengthAwarePaginator ? $pages->total() : ($pages instanceof Collection ? $pages->count() : count($pages->items()));
    }

    public function chunk(Criteria|array $which, int $size, Closure $each): void
    {
        $records = $which instanceof Criteria ? $this->matching($which) : new Collection(array_values(array_filter(array_map($this->find(...), $which))));

        foreach ($records->chunk(max(1, $size)) as $chunk) {
            if ($each($chunk->values()) === false) {
                return;
            }
        }
    }

    public function summarize(Criteria $criteria, array $columns, ?Group $group = null, ?array $groups = null): array
    {
        $all = $this->matching($criteria);
        $results = [];

        foreach ($groups === null || $group === null ? ['' => $all] : $all->groupBy($group->getKey(...)) as $key => $records) {
            foreach ($columns as $column) {
                $values = $records->map($column->getState(...))->reject(fn (mixed $value): bool => $value === null || $value === '')
                    ->map(fn (mixed $value): mixed => $value instanceof BackedEnum ? $value->value : $value)->all();

                foreach ($column->getSummaries() as $number => $summary) {
                    $results[(string) $key][$column->getName()][$number] = $summary->workWith(array_values($values));
                }
            }
        }

        return $results;
    }

    public function reorder(string $column, array $keys): void
    {
        throw new LogicException('Duo: the records of this table don\'t come from a database, so Duo can\'t save their order. Use ->reorderable(using: fn (array $keys) => ...).');
    }
}
