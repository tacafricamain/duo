<?php

declare(strict_types=1);

namespace Duo\Actions;

use Closure;
use Duo\Actions\Components\Actions;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Components\Field;
use Illuminate\Database\Eloquent\Model;

/** Where an action is: on a page, in a list of records, in a component of a form, or at the bottom of the dialog of another action. */
final class Place
{
    /**
     * @param  object  $livewire  The Livewire component
     * @param  string  $owner  Finds the place again: "" for the component itself, "table:row" for the rows of a table, "form:1a2b3c4d" for something in a form, and "dialog-0:" for a dialog
     */
    private function __construct(
        public readonly object $livewire,
        private readonly string $owner = '',
        private readonly ?Component $component = null,
        public readonly ?Action $parent = null,
        private readonly ?Closure $finder = null,
        private readonly ?string $variant = null,
        public readonly bool $prefersIcons = false,
    ) {}

    public static function onPage(object $livewire): self
    {
        return new self($livewire);
    }

    /**
     * In a list of records, such as a table.
     *
     * @param  Closure(string): ?Model  $finder  Finds the record with this key, but only among those that the list may show
     * @param  string|null  $variant  How buttons look here, unless they say so themselves
     * @param  bool  $prefersIcons  Whether a button with an icon is only that icon
     */
    public static function inList(object $livewire, string $list, string $kind, Closure $finder, ?string $variant = null, bool $prefersIcons = false): self
    {
        return new self($livewire, "{$list}:{$kind}", finder: $finder, variant: $variant, prefersIcons: $prefersIcons);
    }

    public static function inDialog(object $livewire, string $dialog, Action $parent): self
    {
        return new self($livewire, "{$dialog}:", parent: $parent);
    }

    public static function inComponent(Component $component): ?self
    {
        $schema = $component->getSchema();
        $livewire = $schema->getLivewire();

        if ($livewire === null) {
            return null;
        }

        $parent = method_exists($livewire, 'getOpenAction') ? $livewire->getOpenAction($schema->getName()) : null;

        return new self($livewire, "{$schema->getName()}:{$component->getToken()}", $component, $parent);
    }

    /** With this the browser says which action it means. See Dialogs::find(). */
    public function pathOf(string $action): string
    {
        return $this->owner === '' ? $action : "{$this->owner}:{$action}";
    }

    /** Whether records are looked up here, instead of among all there are. */
    public function findsRecords(): bool
    {
        return $this->finder !== null;
    }

    public function findRecord(string $key): ?Model
    {
        return $this->finder === null ? null : ($this->finder)($key);
    }

    /** Whether what it is in is there for this user. */
    public function isReachable(): bool
    {
        return $this->component === null || ($this->component->isShown() && (! $this->component instanceof Field || $this->component->isEditable()));
    }

    /** @return array{array<string, Closure(): mixed>, array<class-string, Closure(): mixed>} What closures can ask for because of the place */
    public function getContext(): array
    {
        if ($this->component !== null) {
            return $this->component->getContext();
        }

        [$named, $typed] = $this->parent?->getSchema()?->getContext() ?? [[], []];
        $livewire = fn (): object => $this->livewire;

        return [[...$named, 'livewire' => $livewire], [...$typed, $this->livewire::class => $livewire]];
    }

    /** How a button looks here, unless it says so itself. Null if the place doesn't care. */
    public function getVariant(): ?string
    {
        return $this->variant ?? match (true) {
            $this->component instanceof Actions => 'tonal',
            // At the end of a section, in a field, or beside the buttons of a dialog.
            $this->component !== null, $this->parent !== null => 'text',
            default => null,
        };
    }

    public function getComponent(): ?Component
    {
        return $this->component;
    }
}
