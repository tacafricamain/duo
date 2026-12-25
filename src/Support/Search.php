<?php

declare(strict_types=1);

namespace Duo\Support;

use Illuminate\Database\Eloquent\Builder;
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
        // PostgreSQL's own "like" is strict about capitals.
        $like = $base->getConnection() instanceof PostgresConnection ? 'ilike' : 'like';
        // SQLite has no escape character unless it is told.
        $base->whereRaw("{$base->getGrammar()->wrap($column)} {$like} ? escape '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text).'%']);
    }
}
