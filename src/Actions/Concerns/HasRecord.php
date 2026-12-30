<?php

declare(strict_types=1);

namespace Duo\Actions\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use LogicException;

/** What the action is about. */
trait HasRecord
{
    private Model|Closure|null $record = null;

    /** @var class-string<Model>|null */
    private ?string $model = null;

    private string|Closure|null $modelLabel = null;

    /** The record of one button, or a record that was made just now. */
    private ?Model $given = null;

    private ?string $key = null;

    /** The record for all buttons of this action. In a form or a dialog it is the record of that, unless you say otherwise. */
    public function record(Model|Closure|null $record): static
    {
        $this->record = $record ?? fn (): null => null;

        return $this;
    }

    /** @param  class-string<Model>  $model  The kind of record. Needed to make a new one, and for buttons made with for() */
    public function model(string $model): static
    {
        $this->model = $model;

        return $this;
    }

    /**
     * The kind of record, unless the action has one already.
     *
     * @internal
     *
     * @param  class-string<Model>  $model
     */
    public function about(string $model, ?string $label = null): static
    {
        $this->model ??= $model;
        $this->modelLabel ??= $this->model === $model ? $label : null;

        return $this;
    }

    /**
     * The record of the page around it, unless the action has one or is about something else.
     *
     * @internal
     *
     * @param  Closure(): ?Model  $record
     * @param  class-string<Model>  $model
     */
    public function aboutRecord(Closure $record, string $model, ?string $label = null): static
    {
        if ($this->record === null && ($this->model === null || is_a($model, $this->model, true))) {
            $this->record = $record;
        }

        return $this->about($model, $label);
    }

    /** What people call such a record, for texts like "Delete client?". Without it: the name of the class. */
    public function modelLabel(string|Closure|null $label): static
    {
        $this->modelLabel = $label;

        return $this;
    }

    /** The same action, for the button of one record in a list: `{{ $this->delete->for($client) }}`. Needs model(). */
    public function for(Model $record): static
    {
        $class = $this->model ?? throw new LogicException('Duo: '.$this->describe().' needs to know the kind of record: ->model('.class_basename($record).'::class).');

        if (! $record instanceof $class) {
            throw new LogicException('Duo: '.$this->describe()." is about {$class}, and got a ".$record::class.'.');
        }

        $copy = clone $this;
        $copy->given = $record;
        $copy->key = (string) $record->getKey();

        return $copy;
    }

    /**
     * The same action, about the record with this key. The record is null if it doesn't exist any more.
     *
     * @internal
     *
     * @param  array<string, mixed>  $arguments
     */
    public function resume(?string $key, array $arguments): ?static
    {
        $copy = $this->with($arguments);

        if ($key === null) {
            return $copy;
        }

        $place = $this->getPlace();
        $record = match (true) {
            // Only what the list itself can show. The object on the page may be older than that.
            $place?->findsRecords() => ($found = $place->findRecord($key)) === null ? null : $this->findOnPage($key) ?? $found,
            default => $this->findOnPage($key) ?? ($this->model === null ? null : self::query($this->model)->find($key)),
        };

        return $record === null ? null : $copy->for($record);
    }

    /** If the page itself has this record in a property, it has to be the same object, so that the page shows what changed. */
    private function findOnPage(string $key): ?Model
    {
        $livewire = $this->getLivewire();

        foreach ($livewire === null ? [] : get_object_vars($livewire) as $value) {
            if ($value instanceof Model && $this->model !== null && is_a($value, $this->model) && (string) $value->getKey() === $key) {
                return $value;
            }
        }

        return null;
    }

    /**
     * Also finds deleted records, for restoring them.
     *
     * @param  class-string<Model>  $class
     * @return Builder<Model>
     */
    private static function query(string $class): Builder
    {
        $query = $class::query();

        return self::softDeletes($class) ? $query->withoutGlobalScope(SoftDeletingScope::class) : $query;
    }

    /** @param  class-string<Model>|Model  $model */
    protected static function softDeletes(string|Model $model): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($model), true);
    }

    public function getRecord(): ?Model
    {
        if ($this->given !== null) {
            return $this->given;
        }

        if ($this->record !== null) {
            return $this->record instanceof Closure ? $this->evaluate($this->record) : $this->record;
        }

        // An action about another kind of record has nothing to do with the one around it.
        $around = $this->getPlace()?->getComponent()?->getRecord() ?? $this->getParent()?->getRecord();

        return $this->model === null || $around instanceof $this->model ? $around : null;
    }

    /** The record whose values the fields of the dialog start with. */
    protected function getRecordToFill(): ?Model
    {
        return $this->getRecord();
    }

    /** After this, everything is about a record that was made or found just now. */
    protected function useRecord(Model $record): void
    {
        $this->given = $record;
    }

    /** @return class-string<Model>|null */
    public function getModel(): ?string
    {
        $record = $this->model === null ? $this->getRecord() : null;

        return $this->model ?? ($record === null ? null : $record::class);
    }

    public function getModelLabel(): string
    {
        return (string) ($this->evaluate($this->modelLabel) ?? Str::lower(Str::headline(class_basename($this->getModel() ?? ''))));
    }

    protected function getKeyOfButton(): ?string
    {
        return $this->key;
    }
}
