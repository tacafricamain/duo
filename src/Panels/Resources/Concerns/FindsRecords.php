<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use LogicException;

/** Which records a resource has. Everything finds them here, so what is left out here is nowhere to be found. */
trait FindsRecords
{
    /**
     * Every record that this resource may show. Leave some out here, and no page, link or button can reach them:
     *
     *     return parent::query()->where('clinic_id', auth()->user()->clinic_id);
     *
     * @return Builder<Model>
     */
    public static function query(): Builder
    {
        return static::getModel()::query();
    }

    /** Whether the pages about one record also open those that were deleted. */
    public static function findsDeleted(): bool
    {
        return (bool) static::setting('findsDeleted', false);
    }

    /**
     * Its records, or only those that belong to one record of the parent.
     *
     * @internal
     *
     * @return Builder<Model>
     */
    final public static function queryFor(?Model $parent): Builder
    {
        $query = static::query();

        if ($parent === null) {
            return $query;
        }

        $relation = self::relationOf($parent);

        if ($relation instanceof HasOneOrMany) {
            return $query->mergeConstraintsFrom($relation->getQuery());
        }

        return $query->whereIn($query->getModel()->getQualifiedKeyName(), $relation->getQuery()->toBase()->select($relation->getRelated()->getQualifiedKeyName()));
    }

    /** @return Relation<Model, Model, mixed> */
    private static function relationOf(Model $parent): Relation
    {
        $name = static::getRelationship();

        if (! $parent->isRelation($name)) {
            throw new LogicException('Duo: '.static::class.' is a part of '.static::getParent().', but '.$parent::class." has no relationship {$name}(). Say what it is called: protected static string \$relationship = '...';");
        }

        /** @var Relation<Model, Model, mixed> */
        return $parent->{$name}();
    }

    /**
     * One of its records, by what is in the address. Null if there is none, or if it isn't one of those in query().
     *
     * @internal
     *
     * @param  bool  $isAddress  Whether it is the route key, and not the key itself
     */
    final public static function findRecord(string $key, ?Model $parent = null, bool $isAddress = true): ?Model
    {
        $query = static::queryFor($parent);
        $model = $query->getModel();
        $name = $isAddress ? $model->getRouteKeyName() : $model->getKeyName();

        if (static::findsDeleted()) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
        }

        // PostgreSQL stops at text, or at a number that is too long, for a column with numbers.
        if ($name === $model->getKeyName() && $model->getKeyType() === 'int' && preg_match('/^\d{1,18}$/', $key) !== 1) {
            return null;
        }

        try {
            $found = $isAddress ? $model->resolveRouteBindingQuery($query, $key) : $query->whereKey($key);

            /** @var Model|null */
            return $found->first();
        } catch (ModelNotFoundException) {
            // Something that can't be a UUID, for example.
            return null;
        }
    }

    /**
     * A new one to fill in. It belongs to the parent already.
     *
     * @internal
     */
    final public static function newRecord(?Model $parent): Model
    {
        $class = static::getModel();
        $relation = $parent === null ? null : self::relationOf($parent);

        return match (true) {
            $relation === null, $relation instanceof BelongsToMany => new $class,
            $relation instanceof HasOneOrMany => $relation->make(),
            default => throw new LogicException('Duo: '.static::class." can't make a record for the relationship ".static::getRelationship().'(), because it goes through another model. Take the page "create" out of getPages().'),
        };
    }

    /**
     * What has to happen after a new record is saved, to make it one of the parent's.
     *
     * @internal
     */
    final public static function connect(Model $record, ?Model $parent): void
    {
        $relation = $parent === null ? null : self::relationOf($parent);

        if ($relation instanceof BelongsToMany) {
            $relation->syncWithoutDetaching([$record->getKey()]);
        }
    }
}
