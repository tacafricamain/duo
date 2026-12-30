<?php

declare(strict_types=1);

namespace Duo\Tables\Filters;

use Closure;
use Duo\Forms\Components\Toggle;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Components\Field;
use Duo\Schemas\Components\Fieldset;
use Duo\Support\Evaluator;
use Duo\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

/**
 * Leaves out records. By itself it is a switch that is on or off:
 *
 *     Filter::make('is_active')->query(fn (Builder $query) => $query->where('is_active', true))
 *
 * With schema() it has fields of its own, and the query gets what was filled in as $data.
 */
class Filter
{
    protected ?Table $table = null;

    private string|Closure|null $label = null;

    private bool|Closure $visible = true;

    private bool|Closure $hidden = false;

    private ?Closure $query = null;

    private ?Closure $matches = null;

    /** @var list<Component> */
    private array $components = [];

    private ?Closure $indicator = null;

    private mixed $default = null;

    private ?Closure $configures = null;

    final public function __construct(private readonly string $name)
    {
        if (preg_match('/^[A-Za-z_][\w-]*$/', $name) !== 1) {
            throw new InvalidArgumentException("Duo: \"{$name}\" can't be the name of a filter. Use letters, digits and _. For another column, add ->column('doctor.name').");
        }

        $this->setUp();
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    /** Settings that every filter of this kind starts with. */
    protected function setUp(): void {}

    /** @internal */
    public function attachTo(Table $table): void
    {
        $this->table = $table;
    }

    // --- Settings

    public function label(string|Closure $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function visible(bool|Closure $visible = true): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function hidden(bool|Closure $hidden = true): static
    {
        $this->hidden = $hidden;

        return $this;
    }

    /** @param  Closure  $query  Changes the $query. Can also ask for $state, or $data if the filter has a schema() */
    public function query(Closure $query): static
    {
        $this->query = $query;

        return $this;
    }

    /** @param  Closure  $matches  Whether a $record stays, for a table whose records don't come from a database. Can also ask for $state and $data */
    public function matches(Closure $matches): static
    {
        $this->matches = $matches;

        return $this;
    }

    /** @param  list<Component>  $components  Fields of its own, for a filter that needs more than a switch */
    public function schema(array $components): static
    {
        $this->components = $components;

        return $this;
    }

    /** @param  Closure  $indicator  What the chip of the filter says. Can ask for $state and $data. Null shows no chip */
    public function indicator(Closure $indicator): static
    {
        $this->indicator = $indicator;

        return $this;
    }

    /** What it starts with. For a filter with a schema(), an array with the values of its fields. */
    public function default(mixed $default = true): static
    {
        $this->default = $default;

        return $this;
    }

    /** @param  Closure  $configure  Changes the field that the filter makes: ->field(fn (Select $field) => $field->hint('...')) */
    public function field(Closure $configure): static
    {
        $this->configures = $configure;

        return $this;
    }

    // --- Asking

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return (string) ($this->evaluate($this->label) ?? Str::ucfirst(str_replace(['_', '-'], ' ', Str::snake((string) preg_replace('/_id$/', '', $this->name)))));
    }

    public function isVisible(): bool
    {
        return $this->evaluate($this->visible) && ! $this->evaluate($this->hidden);
    }

    public function getDefault(): mixed
    {
        return $this->evaluate($this->default);
    }

    /** Whether it has fields of its own, from schema(). */
    public function hasSchema(): bool
    {
        return $this->components !== [];
    }

    /** What people fill in. */
    public function toComponent(): Component
    {
        if ($this->components !== []) {
            return Fieldset::make($this->getLabel())->statePath($this->name)->schema($this->components);
        }

        $field = $this->makeField()->label($this->getLabel())->default($this->getDefault());

        return $this->configures === null ? $field : Evaluator::run($this->configures, [], [$field::class => fn (): Field => $field], $this->describe()) ?? $field;
    }

    protected function makeField(): Field
    {
        return Toggle::make($this->name);
    }

    /**
     * Whether it leaves anything out now.
     *
     * @param  mixed  $state  What was filled in: one value, or an array of them if there is a schema()
     */
    public function isActive(mixed $state): bool
    {
        if ($this->components !== [] || is_array($state)) {
            return array_filter(Arr::flatten((array) $state), fn (mixed $value): bool => $value !== null && $value !== '' && $value !== false) !== [];
        }

        return $state !== null && $state !== '' && $state !== false;
    }

    /**
     * @param  Builder<Model>  $query
     *
     * @internal
     */
    public function apply(Builder $query, mixed $state): void
    {
        $this->query === null ? $this->change($query, $state) : $this->evaluate($this->query, $state, $query);
    }

    /**
     * What it does if there is no query().
     *
     * @param  Builder<Model>  $query
     */
    protected function change(Builder $query, mixed $state): void
    {
        throw new LogicException('Duo: '.$this->describe().' needs a ->query(fn (Builder $query) => ...) that says what it leaves out.');
    }

    /** @internal */
    public function keeps(Model $record, mixed $state): bool
    {
        return $this->matches === null ? $this->fits($record, $state) : (bool) $this->evaluate($this->matches, $state, null, $record);
    }

    /** What it does if there is no matches(). */
    protected function fits(Model $record, mixed $state): bool
    {
        throw new LogicException('Duo: '.$this->describe().' needs ->matches(fn ($record) => ...), because the records of this table don\'t come from a database.');
    }

    /** What its chip says, or null for no chip. */
    public function getIndicator(mixed $state): ?string
    {
        $text = $this->indicator === null ? $this->describeState($state) : $this->evaluate($this->indicator, $state);

        return $text === null || $text === '' ? null : (string) $text;
    }

    protected function describeState(mixed $state): ?string
    {
        return $this->getLabel();
    }

    /**
     * Runs a closure of this filter. It can ask for $state, $data, $filter, $table and $livewire, and $query or $record where there is one.
     *
     * @param  Builder<Model>|null  $query
     */
    protected function evaluate(mixed $value, mixed $state = null, ?Builder $query = null, ?Model $record = null): mixed
    {
        if (! $value instanceof Closure) {
            return $value;
        }

        $livewire = fn (): ?object => $this->table?->getLivewire();

        return Evaluator::run($value, [
            'state' => fn (): mixed => $state,
            'data' => fn (): array => (array) $state,
            'filter' => fn (): static => $this,
            'table' => fn (): ?Table => $this->table,
            'livewire' => $livewire,
            ...($query === null ? [] : ['query' => fn (): Builder => $query]),
            ...($record === null ? [] : ['record' => fn (): Model => $record]),
        ], [
            ...($query === null ? [] : [$query::class => fn (): Builder => $query]),
            ...($record === null ? [] : [Model::class => fn (): Model => $record]),
        ], $this->describe());
    }

    /** For messages to the developer. */
    protected function describe(): string
    {
        return class_basename($this)."::make('{$this->name}')";
    }
}
