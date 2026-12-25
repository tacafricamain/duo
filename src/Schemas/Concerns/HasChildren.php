<?php

declare(strict_types=1);

namespace Duo\Schemas\Concerns;

use Closure;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Schema;

/** For whatever holds components: the schema itself, and layouts such as a section. */
trait HasChildren
{
    /** @var array<array-key, Component|null|false>|Closure */
    private array|Closure $children = [];

    /** @var list<Component>|null */
    private ?array $attached = null;

    private int $attachedAt = -1;

    private bool $attaching = false;

    /** @var int|array<string, int>|Closure */
    private int|array|Closure $columns = 1;

    /**
     * What is inside. A closure is asked again whenever a value changes. Empty items are left out, so that
     * `$isAdmin ? TextInput::make('role') : null` works.
     *
     * @param  array<array-key, Component|null|false>|Closure  $components
     */
    public function schema(array|Closure $components): static
    {
        $this->children = $components;
        $this->attached = null;

        return $this;
    }

    /**
     * Columns next to each other: 2, or ['md' => 2, 'xl' => 4]. A plain number counts from tablets up; phones get one.
     *
     * @param  int|array<string, int>|Closure  $columns
     */
    public function columns(int|array|Closure $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    /** @return int|array<string, int> */
    public function getColumns(): int|array
    {
        return $this->evaluate($this->columns);
    }

    /** @return list<Component> Hidden ones too */
    public function getChildren(): array
    {
        $changes = $this->children instanceof Closure;
        $version = $this->getSchema()->getVersion();

        // A closure that reads another field makes the schema look for that field, and so ends up here again.
        if ($this->attaching) {
            return [];
        }

        if ($this->attached === null || ($changes && $this->attachedAt !== $version)) {
            $this->attaching = true;

            try {
                $this->attached = $this->attach(array_values(array_filter((array) $this->evaluate($this->children))));
                $this->attachedAt = $version;
            } finally {
                $this->attaching = false;
            }
        }

        return $this->attached;
    }

    /**
     * @param  list<Component>  $components
     * @return list<Component>
     */
    private function attach(array $components): array
    {
        $keys = [];

        foreach ($components as $index => $component) {
            $key = $component->getOwnKey() ?? (string) $index;
            // Two fields with the same name are fine, as long as only one of them is visible at a time.
            $keys[$key] = ($keys[$key] ?? 0) + 1;
            $component->attachTo($this->getSchema(), $this instanceof Component ? $this : null, $key.($keys[$key] > 1 ? "~{$keys[$key]}" : ''));
        }

        return $components;
    }

    abstract public function getSchema(): Schema;

    abstract public function evaluate(mixed $value): mixed;
}
