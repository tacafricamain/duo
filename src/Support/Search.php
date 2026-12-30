<?php

declare(strict_types=1);

namespace Duo\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\PostgresConnection;

final class Search
{
    /**
     * Rows with this text somewhere in the column, whatever the case. Works the same on every database.
     *
     * @param  Builder<*>  $query
     */
    public static function contains(Builder $query, string $column, string $text): void
    {
        $base = $query->getQuery();
        $connection = $base->getConnection();
        $wrapped = $base->getGrammar()->wrap($column);
        $like = 'like';

        if ($connection instanceof PostgresConnection) {
            // Its own "like" is strict about capitals, and only knows text: not a number, a date or JSON.
            [$wrapped, $like] = ["({$wrapped})::text", 'ilike'];
        } elseif ($connection instanceof MySqlConnection && self::isJson($query, $column)) {
            // MySQL and MariaDB are strict about capitals in JSON.
            [$wrapped, $text] = ["lower({$wrapped})", mb_strtolower($text)];
        }

        // SQLite has no escape character unless it is told.
        $base->whereRaw("{$wrapped} {$like} ? escape '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%']);
    }

    /** @param  Builder<*>  $query */
    private static function isJson(Builder $query, string $column): bool
    {
        return str_contains($column, '->')
            || $query->getModel()->hasCast(substr((string) strrchr(".{$column}", '.'), 1), ['array', 'json', 'json:unicode', 'object', 'collection']);
    }
}
