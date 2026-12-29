<?php

declare(strict_types=1);

namespace Duo\Actions;

use Closure;
use Duo\Actions\Components\Actions;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Components\Field;

/** Where an action is: on a page, in a component of a form, or at the bottom of the dialog of another action. */
final class Place
{
    /**
     * @param  object  $livewire  The Livewire component
     * @param  string  $owner  Finds the place again: "" for the component itself, "form:1a2b3c4d" for something in a form, and "dialog-0:" for a dialog
     */
    private function __construct(
        public readonly object $livewire,
        private readonly string $owner = '',
        private readonly ?Component $component = null,
        public readonly ?Action $parent = null,
    ) {}

    public static function onPage(object $livewire): self
    {
        return new self($livewire);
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
        return match (true) {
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
