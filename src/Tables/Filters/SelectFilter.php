<?php

declare(strict_types=1);

namespace Duo\Tables\Filters;

use BackedEnum;
use Closure;
use Duo\Forms\Components\Select;
use Duo\Schemas\Components\Field;
use Duo\Support\Options;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Keeps the records with one of the chosen values. */
final class SelectFilter extends ColumnFilter
{
    /** @var array<array-key, mixed>|Arrayable<array-key, mixed>|string|Closure */
    private array|Arrayable|string|Closure $options = [];

    private bool $multiple = false;

    private bool $searchable = false;

    private bool $preload = false;

    private ?string $relation = null;

    private string $title = 'name';

    private ?Closure $changesQuery = null;

    private ?string $placeholder = null;

    /** @param  array<array-key, mixed>|Arrayable<array-key, mixed>|class-string<BackedEnum>|Closure  $options  value => label, or an enum */
    public function options(array|Arrayable|string|Closure $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;

        return $this;
    }

    /** Adds a search box. With a relationship the server searches, unless you also use preload(). */
    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    public function preload(bool $preload = true): static
    {
        $this->preload = $preload;

        return $this;
    }

    /**
     * @param  string|null  $name  The method of the model, such as "doctor". Without it, that is the name of the filter
     * @param  string  $title  The column to show and to search
     * @param  Closure|null  $modifyQueryUsing  Gets $query. Whatever it leaves out can't be chosen
     */
    public function relationship(?string $name = null, string $title = 'name', ?Closure $modifyQueryUsing = null): static
    {
        $this->relation = $name ?? Str::camel((string) preg_replace('/_id$/', '', $this->getName()));
        $this->title = $title;
        $this->changesQuery = $modifyQueryUsing;

        return $this;
    }

    /** What it says while nothing is chosen. Without it: "All". */
    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    protected function makeField(): Field
    {
        $field = Select::make($this->getName())->multiple($this->multiple)->searchable($this->searchable)->preload($this->preload)->placeholder($this->placeholder ?? __('duo::tables.all'));

        return $this->relation === null ? $field->options(fn (): array => Options::from($this->evaluate($this->options))) : $field->relationship($this->relation, $this->title, $this->changesQuery);
    }

    /** @param  Builder<Model>  $query */
    protected function change(Builder $query, mixed $state): void
    {
        $values = array_values((array) $state);

        if ($this->relation === null) {
            $this->where($query, fn (Builder $query, string $column) => $query->whereIn($column, $values));

            return;
        }

        $relation = $query->getModel()->{$this->relation}();

        if ($relation instanceof BelongsTo) {
            $query->whereIn($query->qualifyColumn($relation->getForeignKeyName()), $values);

            return;
        }

        $query->whereHas($this->relation, fn (Builder $query) => $query->whereIn($query->getModel()->getQualifiedKeyName(), $values));
    }

    protected function fits(Model $record, mixed $state): bool
    {
        $value = $this->valueOf($record);

        return array_intersect(array_map(strval(...), array_filter((array) $value, is_scalar(...))), array_map(strval(...), (array) $state)) !== [];
    }

    protected function describeState(mixed $state): string
    {
        $field = $this->table?->getActiveForm()->getField($this->getName());
        $text = $field?->getText() ?? '';

        return $this->getLabel().': '.($text === '' ? implode(', ', array_filter((array) $state, is_scalar(...))) : $text);
    }
}
