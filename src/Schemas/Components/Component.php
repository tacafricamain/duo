<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Duo\Schemas\Concerns\HasConditions;
use Duo\Schemas\Concerns\HasPlace;
use Duo\Schemas\Contracts\Part;
use Duo\Schemas\Get;
use Duo\Schemas\Schema;
use Duo\Schemas\Set;
use Duo\Schemas\Views\ComponentView;
use Duo\Support\Evaluator;
use Duo\Ui\Attributes;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;

/** Anything in a schema: a field, a section, a line of text. */
abstract class Component
{
    use HasConditions;
    use HasPlace;

    /** The Blade view that draws it. */
    protected string $view;

    private ?string $ownKey = null;

    private string $key = '';

    private ?Schema $schema = null;

    private ?Component $parent = null;

    /** @var array<string, mixed>|Closure */
    private array|Closure $extraAttributes = [];

    /** @var array<string, mixed> */
    private array $remembered = [];

    private int $rememberedAt = -1;

    /** A name for this component within its parent. Only needed if the parent's schema() is a closure that changes the order. */
    public function key(string $key): static
    {
        $this->ownKey = $key;

        return $this;
    }

    /** Draws this one with a Blade view of your own. It gets the same variables. */
    public function view(string $view): static
    {
        $this->view = $view;

        return $this;
    }

    /**
     * More HTML attributes for the element around it.
     *
     * @param  array<string, mixed>|Closure  $attributes
     */
    public function extraAttributes(array|Closure $attributes): static
    {
        $this->extraAttributes = $attributes;

        return $this;
    }

    // --- The tree

    /** @internal */
    public function attachTo(Schema $schema, ?Component $parent, string $key): void
    {
        $this->schema = $schema;
        $this->parent = $parent;
        $this->key = ltrim(($parent?->getKey() ?? '').'.'.$key, '.');
        $this->rememberedAt = -1;
    }

    public function getSchema(): Schema
    {
        return $this->schema ?? throw new LogicException('Duo: '.$this->describe().' isn\'t part of a schema yet.');
    }

    /** Whether it is in a schema yet. */
    protected function isAttached(): bool
    {
        return $this->schema !== null;
    }

    public function getParent(): ?Component
    {
        return $this->parent;
    }

    /** Unique within the schema. */
    public function getKey(): string
    {
        return $this->key;
    }

    /** @internal */
    public function getOwnKey(): ?string
    {
        return $this->ownKey;
    }

    /** @return list<Component> Hidden ones too */
    public function getChildren(): array
    {
        return [];
    }

    /** Where the components beside this one keep their values. */
    public function getContainerPath(): string
    {
        return $this->parent?->getChildPath() ?? $this->getSchema()->getStatePath();
    }

    /** Where the components inside this one keep their values. */
    public function getChildPath(): string
    {
        return $this->getContainerPath();
    }

    /** The record this component belongs to. Inside a relationship that is the related one. */
    public function getRecord(): ?Model
    {
        return $this->parent === null ? $this->getSchema()->getRecord() : $this->parent->getChildRecord();
    }

    public function getChildRecord(): ?Model
    {
        return $this->getRecord();
    }

    /** @return class-string<Model>|null */
    public function getModel(): ?string
    {
        return $this->parent === null ? $this->getSchema()->getModel() : $this->parent->getChildModel();
    }

    /** @return class-string<Model>|null */
    public function getChildModel(): ?string
    {
        return $this->getModel();
    }

    // --- Closures

    /**
     * Runs a closure of this component. It can ask for $get, $set, $state, $record, $operation, $component, $schema,
     * $livewire, or any class from the container.
     *
     * @param  array<string, mixed>  $more
     */
    public function evaluate(mixed $value, array $more = []): mixed
    {
        if (! $value instanceof Closure) {
            return $value;
        }

        [$named, $typed] = $this->getContext();

        // An option of a select has a record of its own.
        if (($more['record'] ?? null) instanceof Model) {
            $typed[Model::class] = fn (): Model => $more['record'];
        }

        return Evaluator::run($value, [...$named, ...array_map(fn (mixed $item): Closure => fn (): mixed => $item, $more)], $typed, $this->describe());
    }

    /**
     * What a closure of this component can ask for: by name, and by type.
     *
     * @internal
     *
     * @return array{array<string, Closure(): mixed>, array<class-string, Closure(): mixed>}
     */
    public function getContext(): array
    {
        $schema = $this->getSchema();
        $get = fn (): Get => new Get($schema, $this->getContainerPath());
        $set = fn (): Set => new Set($schema, $this->getContainerPath());
        $self = fn (): Component => $this;
        $livewire = fn (): ?object => $schema->getLivewire();

        return [[
            'state' => fn (): mixed => $this->getState(),
            'get' => $get,
            'set' => $set,
            'record' => fn (): ?Model => $this->getRecord(),
            'operation' => fn (): string => $schema->getOperation(),
            'component' => $self,
            'schema' => fn (): Schema => $schema,
            'livewire' => $livewire,
        ], [
            Get::class => $get,
            Set::class => $set,
            Schema::class => fn (): Schema => $schema,
            static::class => $self,
            ...($schema->getLivewire() === null ? [] : [$schema->getLivewire()::class => $livewire]),
            Model::class => fn (): ?Model => $this->getRecord(),
        ]];
    }

    /** What it holds: one value for a field, and all values inside for a layout. */
    public function getState(): mixed
    {
        return $this->getSchema()->getRawValue($this->getChildPath());
    }

    /**
     * Keeps an answer until a value in the schema changes.
     *
     * @template T
     *
     * @param  Closure(): T  $answer
     * @return T
     */
    protected function remember(string $name, Closure $answer): mixed
    {
        $version = $this->getSchema()->getVersion();

        if ($this->rememberedAt !== $version) {
            $this->remembered = [];
            $this->rememberedAt = $version;
        }

        if (! array_key_exists($name, $this->remembered)) {
            $value = $answer();

            // Finding the answer may itself have changed a value.
            if ($version !== $this->getSchema()->getVersion()) {
                return $value;
            }

            $this->remembered[$name] = $value;
        }

        return $this->remembered[$name];
    }

    /** For messages to the developer. */
    protected function describe(): string
    {
        return class_basename($this);
    }

    // --- What it holds besides other components, such as buttons

    /** @return list<Part> */
    protected function parts(): array
    {
        return [];
    }

    /**
     * @internal
     *
     * @return list<Part>
     */
    final public function getParts(): array
    {
        $parts = $this->parts();

        foreach ($parts as $part) {
            $part->attachTo($this);
        }

        return $parts;
    }

    /**
     * The parts as a screen may see them, without those that this user may not see.
     *
     * @return list<Htmlable>
     */
    protected function viewParts(): array
    {
        return array_values(array_filter(array_map(fn (Part $part): ?Htmlable => $part->toView(), $this->getParts())));
    }

    // --- Life of a value. Layouts pass these on to what is inside.

    /**
     * @internal
     *
     * @param  array<array-key, mixed>|null  $values  Values that were given. Null means those of the record
     */
    public function fill(?array $values, bool $onlyMissing = false): void
    {
        foreach ($this->getChildren() as $child) {
            $child->fill($values, $onlyMissing);
        }
    }

    /**
     * Puts the values to save in $data.
     *
     * @internal
     *
     * @param  array<array-key, mixed>  $data
     */
    public function gather(array &$data, string $root): void
    {
        foreach ($this->getChildren() as $child) {
            $child->gather($data, $root);
        }
    }

    /**
     * Called before the record itself is saved, for what has to be in one of its columns.
     *
     * @internal
     */
    public function beforeRecordSaved(Model $record): void
    {
        foreach ($this->getChildren() as $child) {
            $child->beforeRecordSaved($record);
        }
    }

    /**
     * Called when the record exists, for what refers to it.
     *
     * @internal
     */
    public function afterRecordSaved(Model $record): void
    {
        foreach ($this->getChildren() as $child) {
            $child->afterRecordSaved($record);
        }
    }

    // --- Drawing

    /**
     * What the Blade view gets, on top of what every component has.
     *
     * @return array<string, mixed>
     */
    protected function props(): array
    {
        return [];
    }

    /** Everything a screen may know about this component, or null if this user may not see it. */
    public function toView(): ?ComponentView
    {
        return $this->isVisible() ? new ComponentView(...$this->viewArguments()) : null;
    }

    /** @return array<string, mixed> */
    protected function viewArguments(): array
    {
        $children = [];

        foreach ($this->getChildren() as $child) {
            $children[$child->getToken()] = $child->toView();
        }

        return [
            'type' => Str::kebab(class_basename($this)),
            'token' => $this->getToken(),
            'id' => $this->getId(),
            'view' => $this->view,
            'props' => $this->props(),
            'slots' => $children,
            'place' => $this->getPlace(),
            'conditions' => $this->getBrowserConditions(),
            'isHidden' => $this->isHiddenInBrowser(),
            'isDisabledForNow' => $this->isDisabledInBrowser(),
            'extra' => Attributes::make((array) $this->evaluate($this->extraAttributes)),
            'schema' => $this->getSchema(),
        ];
    }

    /** Finds this component again on the page. Doesn't give away the name of a hidden field. */
    public function getToken(): string
    {
        return hash('xxh32', $this->getSchema()->getName().'|'.$this->key);
    }

    /** For id="" in HTML. */
    protected function getId(): string
    {
        return $this->getSchema()->getId().'-'.$this->getToken();
    }
}
