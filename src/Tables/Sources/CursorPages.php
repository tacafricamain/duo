<?php

declare(strict_types=1);

namespace Duo\Tables\Sources;

use Illuminate\Database\Eloquent\Builder;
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

        if ($cursor !== null && $orders !== []) {
            $isEmptyBig = $builder->getQuery()->getConnection() instanceof PostgresConnection;
            $builder->where(fn (Builder $query) => self::after($query, $orders, $cursor, $isEmptyBig));
        }

        $builder->limit($perPage + 1);

        return new CursorPaginator($query->get(), $perPage, $cursor, ['cursorName' => 'page', 'parameters' => $columns]);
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
     * @param  Builder<Model>  $query
     * @param  non-empty-list<array{column: string, direction: string}>  $orders
     * @param  bool  $isEmptyBig  PostgreSQL sorts records without a value as if it were the highest, and other databases as the lowest
     */
    private static function after(Builder $query, array $orders, Cursor $cursor, bool $isEmptyBig): void
    {
        ['column' => $column, 'direction' => $direction] = array_shift($orders);
        $value = $cursor->parameter($column);
        $isEmptyFirst = $isEmptyBig === ($direction === 'desc');

        match (true) {
            $value !== null => $query->where($column, $direction === 'asc' ? '>' : '<', $value),
            $isEmptyFirst => $query->whereNotNull($column),
            default => null,
        };

        // The key is last, and never empty.
        if ($orders === []) {
            return;
        }

        if ($value !== null && ! $isEmptyFirst) {
            $query->orWhereNull($column);
        }

        $query->orWhere(fn (Builder $query) => $query->where($column, $value)->where(fn (Builder $query) => self::after($query, $orders, $cursor, $isEmptyBig)));
    }
}
