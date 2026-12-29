<?php

declare(strict_types=1);

namespace Duo\Forms\Concerns;

use Closure;
use Duo\Support\Search;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use LogicException;

/** Lets a field with options take them from a relationship, and save to it: belongsTo, belongsToMany and morphToMany. */
trait HasRelatedOptions
{
    /** How many records one search returns. */
    private const int FOUND = 50;

    private ?string $relation = null;

    private string $titleColumn = 'name';

    private ?Closure $changesQuery = null;

    private ?Closure $labelsRecord = null;

    /** @var array<string, mixed>|Closure */
    private array|Closure $pivot = [];

    /**
     * @param  string|null  $name  The method of the model, such as "doctor". Without it, that is the name of the field
     * @param  string  $title  The column to show and to search
     * @param  Closure|null  $modifyQueryUsing  Gets $query. Whatever it leaves out can't be chosen, also not by changing the page
     */
    public function relationship(?string $name = null, string $title = 'name', ?Closure $modifyQueryUsing = null): static
    {
        $this->relation = $name ?? Str::camel((string) preg_replace('/_id$/', '', Str::afterLast($this->getName(), '.')));
        $this->titleColumn = $title;
        $this->changesQuery = $modifyQueryUsing;

        return $this;
    }

    /** @param  Closure  $label  Gets the related $record, and returns the text to show for it */
    public function optionLabelUsing(Closure $label): static
    {
        $this->labelsRecord = $label;

        return $this;
    }

    /**
     * Columns to fill in the table between the two, such as ['added_by' => auth()->id()].
     *
     * @param  array<string, mixed>|Closure  $values  A closure gets the $key of the related record
     */
    public function pivotData(array|Closure $values): static
    {
        $this->pivot = $values;

        return $this;
    }

    protected function hasRelationship(): bool
    {
        return $this->relation !== null;
    }

    /** @return BelongsTo<Model, Model>|BelongsToMany<Model, Model> */
    private function getRelation(?Model $record = null): BelongsTo|BelongsToMany
    {
        $class = $this->getModel() ?? throw new LogicException('Duo: '.$this->describe()."->relationship('{$this->relation}') needs to know the model. Add ->model(...) to the form.");
        $relation = ($record ?? $this->getRecord() ?? new $class)->{$this->relation}();

        if (! $relation instanceof BelongsTo && ! $relation instanceof BelongsToMany) {
            throw new LogicException("Duo: {$class}::{$this->relation}() has to be belongsTo, belongsToMany or morphToMany here. For hasOne and morphOne, use Group::make()->relationship().");
        }

        if ($relation instanceof BelongsToMany !== $this->isMultiple()) {
            throw new LogicException('Duo: '.$this->describe().' '.($this->isMultiple() ? "can have several values, but {$class}::{$this->relation}() has one record." : "has one value, but {$class}::{$this->relation}() has several. Add ->multiple()."));
        }

        return $relation;
    }

    /** The column that the chosen value is in. */
    private function getKeyColumn(): string
    {
        $relation = $this->getRelation();

        return $relation instanceof BelongsTo ? $relation->getOwnerKeyName() : $relation->getRelatedKeyName();
    }

    /**
     * What this user may choose from.
     *
     * @return EloquentBuilder<Model>
     */
    private function getOptionsQuery(): EloquentBuilder
    {
        $query = $this->getRelation()->getRelated()->newQuery();
        $changed = $this->changesQuery === null ? null : $this->evaluate($this->changesQuery, ['query' => $query]);

        return $changed instanceof EloquentBuilder ? $changed : $query;
    }

    /**
     * @return array<array-key, string>
     */
    private function getLabels(Builder $query): array
    {
        $key = $this->getKeyColumn();

        // The query may have an order of its own.
        if ($query instanceof EloquentBuilder && $query->getQuery()->orders === null) {
            $query->orderBy($query->qualifyColumn($this->titleColumn));
        }

        $labels = [];

        foreach ($query->get() as $record) {
            $labels[$record->getAttribute($key)] = (string) ($this->labelsRecord === null ? $record->getAttribute($this->titleColumn) : $this->evaluate($this->labelsRecord, ['record' => $record]));
        }

        return $labels;
    }

    /** @return array<array-key, string> */
    protected function getRelatedOptions(): array
    {
        // What the record has now can stay, even if it couldn't be chosen any more: a doctor who has left.
        return $this->getLabels($this->getOptionsQuery()) + $this->getRelatedLabels($this->getSavedKeys());
    }

    /**
     * @param  list<mixed>  $keys
     * @return array<array-key, string>
     */
    protected function getRelatedLabels(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $query = $this->getRelation()->getRelated()->newQuery();

        return $this->getLabels($query->whereIn($query->qualifyColumn($this->getKeyColumn()), $keys));
    }

    /** @return array<array-key, string> */
    protected function searchRelated(string $search): array
    {
        $query = $this->getOptionsQuery();

        if ($search !== '') {
            Search::contains($query, $query->qualifyColumn($this->titleColumn), $search);
        }

        return $this->getLabels($query->limit(self::FOUND));
    }

    /** @return class-string<Model> */
    protected function getRelatedModel(): string
    {
        return $this->getRelation()->getRelated()::class;
    }

    protected function getOptionValue(Model $record): mixed
    {
        return $this->hasRelationship() ? $record->getAttribute($this->getKeyColumn()) : $record->getKey();
    }

    /** The record that is chosen now, unless this user couldn't choose it. */
    protected function getChosenRecord(): ?Model
    {
        $value = $this->isMultiple() ? null : $this->getState();

        if (! is_scalar($value) || ! $this->couldBeKey($value)) {
            return null;
        }

        $query = in_array((string) $value, array_map(strval(...), $this->getSavedKeys()), true) ? $this->getRelation()->getRelated()->newQuery() : $this->getOptionsQuery();

        return $query->where($query->qualifyColumn($this->getKeyColumn()), $value)->first();
    }

    /** @return list<mixed> What the record has in the database */
    private function getSavedKeys(): array
    {
        return $this->remember('savedKeys', function (): array {
            $record = $this->getRecord();

            if (! $record?->exists) {
                return [];
            }

            $relation = $this->getRelation();

            if ($relation instanceof BelongsTo) {
                $key = $record->getOriginal($relation->getForeignKeyName());

                return $key === null ? [] : [$key];
            }

            return array_values($relation->newPivotQuery()->pluck($relation->getRelatedPivotKeyName())->all());
        });
    }

    /** Whether the database can compare its key with this at all. PostgreSQL refuses to look for "abc" among numbers. */
    protected function couldBeKey(mixed $value): bool
    {
        $related = $this->getRelation()->getRelated();

        return $value === null || $value === '' || $related->getKeyType() !== 'int' || $this->getKeyColumn() !== $related->getKeyName()
            || filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    protected function getRelatedRule(): mixed
    {
        $key = $this->getKeyColumn();
        $related = $this->getRelation()->getRelated();

        return Rule::exists($related::class, $key)->where(fn (Query $query) => $query->where(fn (Query $either) => $either
            ->whereIn($key, $this->getOptionsQuery()->reorder()->select($related->qualifyColumn($key)))
            ->orWhereIn($key, $this->getSavedKeys())));
    }

    protected function fromRecord(): mixed
    {
        if (! $this->hasRelationship()) {
            return parent::fromRecord();
        }

        return $this->isMultiple() ? $this->getSavedKeys() : ($this->getSavedKeys()[0] ?? null);
    }

    /** @param  array<array-key, mixed>  $data */
    public function gather(array &$data, string $root): void
    {
        if (! $this->hasRelationship()) {
            parent::gather($data, $root);
        } elseif ($this->isSaved() && ($relation = $this->getRelation()) instanceof BelongsTo) {
            $own = [];
            parent::gather($own, $root);

            // A field called "doctor" is saved in "doctor_id".
            $name = $root === '' ? $this->getPath() : Str::after($this->getPath(), "{$root}.");
            $column = $relation->getForeignKeyName();
            data_set($data, str_contains($name, '.') ? Str::beforeLast($name, '.').".{$column}" : $column, data_get($own, $name));
        }
    }

    public function beforeRecordSaved(Model $record): void
    {
        // The related record that is in memory may be the old one.
        if ($this->hasRelationship() && ! $this->isMultiple() && $this->isSaved()) {
            $record->unsetRelation((string) $this->relation);
        }
    }

    public function afterRecordSaved(Model $record): void
    {
        if (! $this->hasRelationship() || ! $this->isMultiple() || ! $this->isSaved()) {
            return;
        }

        $relation = $this->getRelation($record);

        if ($relation instanceof BelongsToMany) {
            $chosen = array_values((array) $this->getState());
            $key = $this->getKeyColumn();
            $has = $relation->newPivotQuery()->pluck($relation->getRelatedPivotKeyName())->all();
            // Links to records that this user can't choose from aren't theirs to remove.
            $visible = $has === [] ? [] : $this->getOptionsQuery()->whereIn($relation->getRelated()->qualifyColumn($key), $has)->pluck($relation->getRelated()->qualifyColumn($key))->all();
            $removed = array_values(array_diff($visible, $chosen));

            $removed === [] || $relation->detach($removed);
            $relation->syncWithoutDetaching(array_combine($chosen, array_map(fn (mixed $id): array => (array) $this->evaluate($this->pivot, ['key' => $id]), $chosen)));
            $record->unsetRelation((string) $this->relation);
        }
    }
}
