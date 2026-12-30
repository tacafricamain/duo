<?php

declare(strict_types=1);

namespace Duo\Tables\Sources;

use Closure;
use Duo\Support\Search;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Expression as Raw;
use LogicException;

/** Finds what a name such as "doctor.name" is in the database, to search in it and to sort by it. */
final class DatabaseColumn
{
    /**
     * Adds "or it has this word" to the query, also through relationships.
     *
     * @param  Builder<Model>  $query
     */
    public static function search(Builder $query, string $name, string $word): void
    {
        [$relationships, $column] = self::split($query->getModel(), $name);

        if ($relationships === []) {
            $query->orWhere(fn (Builder $query) => Search::contains($query, $query->qualifyColumn($column), $word));

            return;
        }

        $query->orWhereHas(implode('.', $relationships), fn (Builder $query) => Search::contains($query, $query->qualifyColumn($column), $word));
    }

    /**
     * @param  Builder<Model>  $query
     * @param  'asc'|'desc'  $direction
     */
    public static function sort(Builder $query, string $name, string $direction): void
    {
        [$relationships, $column] = self::split($query->getModel(), $name);

        // An alias, such as visits_count, isn't a column of the table.
        $query->orderBy(match (true) {
            $relationships !== [] => self::subquery($query, $relationships, $column),
            self::isAlias($query, $column) => $column,
            default => $query->qualifyColumn($column),
        }, $direction);
    }

    /**
     * Adds a condition about the column to the query, also through relationships.
     *
     * @param  Builder<Model>  $query
     * @param  Closure(Builder<Model>, string): mixed  $where  Gets the query of the table that the column is in, and its full name
     */
    public static function where(Builder $query, string $name, Closure $where): void
    {
        [$relationships, $column] = self::split($query->getModel(), $name);

        $relationships === []
            ? $query->where(fn (Builder $query): mixed => $where($query, $query->qualifyColumn($column)))
            : $query->whereHas(implode('.', $relationships), fn (Builder $query): mixed => $where($query, $query->qualifyColumn($column)));
    }

    /**
     * What to group or sort by. A relationship becomes a small query, so that no row is lost or doubled as in a join.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>|string
     */
    public static function expression(Builder $query, string $name): Builder|string
    {
        [$relationships, $column] = self::split($query->getModel(), $name);

        return $relationships === [] ? $query->qualifyColumn($column) : self::subquery($query, $relationships, $column);
    }

    /**
     * Adds a value to what the query selects, under a name of its own.
     *
     * @param  Builder<Model>|Expression|string  $expression
     * @param  Builder<Model>  $query
     */
    public static function selectAs(Builder $query, Builder|Expression|string $expression, string $name): void
    {
        $base = $query->getQuery();

        $expression instanceof Builder
            ? $query->selectSub($expression, $name)
            : $query->addSelect(new Raw("{$base->getGrammar()->wrap($expression)} as {$base->getGrammar()->wrap($name)}"));
    }

    /** @return array{list<string>, string} The relationships, and the column with "->" for values in JSON */
    private static function split(Model $model, string $name): array
    {
        $path = explode('.', $name);
        $relationships = [];

        while (count($path) > 1 && $model->isRelation($path[0])) {
            $relationships[] = $segment = array_shift($path);
            $model = $model->{$segment}()->getRelated();
        }

        return [$relationships, implode('->', $path)];
    }

    /** @param  Builder<Model>  $query */
    private static function isAlias(Builder $query, string $column): bool
    {
        foreach ($query->getQuery()->columns ?? [] as $selected) {
            $text = $selected instanceof Expression ? (string) $selected->getValue($query->getGrammar()) : (string) $selected;

            if (preg_match('/\sas\s+["`\[]?'.preg_quote($column, '/').'["`\]]?$/i', $text) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Builder<Model>  $parent
     * @param  non-empty-list<string>  $relationships
     * @return Builder<Model>
     */
    private static function subquery(Builder $parent, array $relationships, string $column): Builder
    {
        $name = array_shift($relationships);
        $relation = Relation::noConstraints(fn (): mixed => $parent->getModel()->{$name}());

        if (! $relation instanceof BelongsTo && ! $relation instanceof HasOne && ! $relation instanceof MorphOne) {
            throw new LogicException("Duo: a table can't be sorted by \"{$name}.{$column}\", because there can be more than one {$name}. Give the column ->sortable(fn (\$query, \$direction) => ...) to say how.");
        }

        $query = $relation->getRelationExistenceQuery($relation->getRelated()->newQuery(), $parent, [])->limit(1);

        if ($relationships === []) {
            return $query->select($query->qualifyColumn($column));
        }

        return $query->selectSub(self::subquery($query, $relationships, $column), 'duo_value');
    }
}
