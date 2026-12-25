<?php

declare(strict_types=1);

namespace Duo\Schemas\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use LogicException;

/** Lets the fields inside a layout belong to a related record: the address of a client. */
trait HasRelationship
{
    private ?string $relationship = null;

    private ?Closure $keepsRelated = null;

    /**
     * What is inside fills and saves the record of a relationship that has one: hasOne, morphOne or belongsTo.
     *
     * @param  Closure|null  $when  Whether there should be a related record at all. Gets $state, the values inside.
     *                              If not, none is made, and one that exists is deleted. Without it there always is one
     */
    public function relationship(string $name, ?Closure $when = null): static
    {
        $this->relationship = $name;
        $this->keepsRelated = $when;

        return $this;
    }

    /** @return BelongsTo<Model, Model>|HasOne<Model, Model>|MorphOne<Model, Model> */
    private function getRelation(?Model $record = null): BelongsTo|HasOne|MorphOne
    {
        $class = $this->getModel() ?? throw new LogicException('Duo: '.$this->describe()."->relationship('{$this->relationship}') needs to know the model. Add ->model(...) to the form.");
        $relation = ($record ?? $this->getRecord() ?? new $class)->{$this->relationship}();

        return $relation instanceof BelongsTo || $relation instanceof HasOne || $relation instanceof MorphOne
            ? $relation
            : throw new LogicException("Duo: {$class}::{$this->relationship}() has to be hasOne, morphOne or belongsTo for a layout. For several records, use a select with ->relationship().");
    }

    public function getChildRecord(): ?Model
    {
        if ($this->relationship === null) {
            return parent::getChildRecord();
        }

        $record = $this->getRecord();

        return $record?->exists ? $record->getRelationValue($this->relationship) : null;
    }

    public function getChildModel(): ?string
    {
        return $this->relationship === null ? parent::getChildModel() : $this->getRelation()->getRelated()::class;
    }

    /** @param  array<array-key, mixed>  $data */
    public function gather(array &$data, string $root): void
    {
        // The related record is saved further down, and has no place among the values of this one.
        if ($this->relationship === null) {
            parent::gather($data, $root);
        }
    }

    public function beforeRecordSaved(Model $record): void
    {
        if ($this->relationship === null) {
            parent::beforeRecordSaved($record);

            return;
        }

        $relation = $this->getRelation($record);

        if ($relation instanceof BelongsTo && $this->isShown() && ! $this->isDisabled()) {
            $old = $record->getRelationValue($this->relationship);

            if ($this->shouldHaveRelated()) {
                $relation->associate($this->saveRelated($old ?? $relation->getRelated()->newInstance()));
            } else {
                // Not deleted: other records may belong to it too.
                $relation->dissociate();
            }
        }
    }

    public function afterRecordSaved(Model $record): void
    {
        if ($this->relationship === null) {
            parent::afterRecordSaved($record);

            return;
        }

        $relation = $this->getRelation($record);

        if (! $relation instanceof BelongsTo && $this->isShown() && ! $this->isDisabled()) {
            $old = $record->getRelationValue($this->relationship);

            if ($this->shouldHaveRelated()) {
                $record->setRelation($this->relationship, $this->saveRelated($old ?? $relation->make()));
            } else {
                $old?->delete();
                $record->setRelation($this->relationship, null);
            }
        }
    }

    private function shouldHaveRelated(): bool
    {
        return $this->keepsRelated === null || (bool) $this->evaluate($this->keepsRelated);
    }

    private function saveRelated(Model $related): Model
    {
        $data = [];

        foreach ($this->getChildren() as $child) {
            $child->gather($data, $this->getChildPath());
        }

        return $this->getSchema()->saveRecord($related, $data, $this->getChildren(), $this->getChildPath());
    }
}
