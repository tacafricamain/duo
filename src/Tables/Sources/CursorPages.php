<?php

declare(strict_types=1);

namespace Duo\Tables\Sources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\PostgresConnection;
use Illuminate\Pagination\Cursor;
use Illuminate\Pagination\CursorPaginator;

/**
 * Pages for very long tables: each starts after the last record of the one before, so that page 90,000 is as fast as the
 * first. Laravel's cursorPaginate() does the same, but stops with an error at the first record without a value.
 */
final class CursorPages
{
    /**
     * @param  Builder<Model>|Relation<Model, Model, mixed>  $query  Sorted, with the key last
     * @return CursorPaginator<int, Model>
     */
    public static function get(Builder|Relation $query, int $perPage, ?string $page): CursorPaginator
    {
        $builder = $query instanceof Relation ? $query->getQuery() : $query;
        /** @var list<array{column: string, direction: string}> $orders */
        $orders = $builder->getQuery()->orders ?? [];
        $columns = array_column($orders, 'column');
        $cursor = self::read($page, $columns);

        if ($cursor?->pointsToPreviousItems()) {
            $builder->reorder();

            foreach ($orders as $at => $order) {
                $orders[$at]['direction'] = $order['direction'] === 'asc' ? 'desc' : 'asc';
                $builder->orderBy($order['column'], $orders[$at]['direction']);
            }
        }

        $isEmptyBig = $builder->getQuery()->getConnection() instanceof PostgresConnection;
        $records = self::fill($query, $cursor === null || $orders === [] ? [[]] : self::parts($orders, $cursor, $isEmptyBig), $perPage + 1);

        return new CursorPaginator($records, $perPage, $cursor, ['cursorName' => 'page', 'parameters' => $columns]);
    }

    /**
     * One question to the database for each part, until the page is full. That is usually one or two.
     *
     * @param  Builder<Model>|Relation<Model, Model, mixed>  $query
     * @param  non-empty-list<list<array{string, string, mixed}>>  $parts
     * @return Collection<int, Model>
     */
    private static function fill(Builder|Relation $query, array $parts, int $count): Collection
    {
        $with = $query->getEagerLoads();
        $query->setEagerLoads([]);
        $records = new Collection;

        foreach ($parts as $part) {
            $copy = clone $query;

            foreach ($part as [$column, $operator, $value]) {
                $copy->where($column, $operator, $value);
            }

            $records = $records->concat($copy->limit($count - $records->count())->get());

            if ($records->count() === $count) {
                break;
            }
        }

        // For all of them together.
        return $records->load($with);
    }

    /**
     * What is in the address can be of another order, or made up. Then it is the first page.
     *
     * @param  list<string>  $columns
     */
    private static function read(?string $page, array $columns): ?Cursor
    {
        $cursor = Cursor::fromEncoded($page);
        $values = $cursor?->toArray() ?? [];

        foreach ($columns as $column) {
            if (! array_key_exists($column, $values) || is_array($values[$column])) {
                return null;
            }
        }

        return $cursor;
    }

    /**
     * Everything after the record that the cursor is about. With "name after Bola, or Bola and id after 7" a database reads
     * all records from the first on. So these are separate parts, in order: "Bola and id after 7", and then "after Bola".
     * For each it can start at the right place in its index.
     *
     * @param  non-empty-list<array{column: string, direction: string}>  $orders
     * @param  bool  $isEmptyBig  PostgreSQL sorts records without a value as if it were the highest, and other databases as the lowest
     * @return non-empty-list<list<array{string, string, mixed}>>
     */
    private static function parts(array $orders, Cursor $cursor, bool $isEmptyBig): array
    {
        $parts = $same = [];

        foreach ($orders as $at => ['column' => $column, 'direction' => $direction]) {
            $value = $cursor->parameter($column);
            $isEmptyFirst = $isEmptyBig === ($direction === 'desc');
            $after = $value === null ? [] : [[...$same, [$column, $direction === 'asc' ? '>' : '<', $value]]];

            // From those without a value to those with one, or the other way around. The key is last, and never empty.
            if ($at !== array_key_last($orders) && ($value === null) === $isEmptyFirst) {
                $after[] = [...$same, [$column, $value === null ? '!=' : '=', null]];
            }

            $parts = [...$after, ...$parts];
            $same[] = [$column, '=', $value];
        }

        return $parts === [] ? [$same] : $parts;
    }
}
