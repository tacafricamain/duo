<?php

declare(strict_types=1);

namespace Duo\Actions;

use Duo\Actions\Views\ActionView;
use Duo\Actions\Views\GroupView;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Contracts\Part;
use Duo\Support\Symbol;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/** Several actions behind one button with a menu, or as buttons that are joined together. A group in a group gets a line around it. */
final class ActionGroup implements Htmlable, Part
{
    private ?string $label = null;

    private ?string $icon = null;

    private ?string $variant = null;

    private bool $isJoined = false;

    /** @param  list<Action|ActionGroup|null|false>  $actions */
    private function __construct(private readonly array $actions) {}

    /** @param  list<Action|ActionGroup|null|false>  $actions */
    public static function make(array $actions): self
    {
        return new self($actions);
    }

    /** What the button is for. Without it: "More actions". */
    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /** Instead of the three dots. */
    public function icon(Symbol|string $icon): self
    {
        $this->icon = $icon instanceof Symbol ? $icon->value : $icon;

        return $this;
    }

    /**
     * Shows the label on the button, instead of only an icon.
     *
     * @param  'filled'|'tonal'|'outlined'|'text'  $variant
     */
    public function button(string $variant = 'outlined'): self
    {
        $this->variant = $variant;

        return $this;
    }

    /** Shows the actions themselves, as buttons that are joined together, instead of a menu. */
    public function joined(bool $joined = true): self
    {
        $this->isJoined = $joined;

        return $this;
    }

    /** The same group, for one record in a list: `{{ $this->group->for($client) }}`. */
    public function for(Model $record): self
    {
        $copy = new self(array_map(fn (Action|ActionGroup $action): Action|ActionGroup => $action->for($record), $this->getActions()));
        [$copy->label, $copy->icon, $copy->variant, $copy->isJoined] = [$this->label, $this->icon, $this->variant, $this->isJoined];

        return $copy;
    }

    /**
     * The kind of record, for actions that don't have one already.
     *
     * @internal
     *
     * @param  class-string<Model>  $model
     */
    public function about(string $model, ?string $label = null): self
    {
        foreach ($this->getActions() as $action) {
            $action->about($model, $label);
        }

        return $this;
    }

    /** @return list<Action|ActionGroup> */
    public function getActions(): array
    {
        return array_values(array_filter($this->actions));
    }

    public function getName(): string
    {
        return 'group';
    }

    /** @internal */
    public function placeAt(Place $place): self
    {
        foreach ($this->getActions() as $action) {
            $action->placeAt($place);
        }

        return $this;
    }

    /** @internal */
    public function attachTo(Component $component): void
    {
        foreach ($this->getActions() as $action) {
            $action->attachTo($component);
        }
    }

    /** Null if there is nothing in it for this user. */
    public function toView(): ?GroupView
    {
        $actions = array_values(array_filter(array_map(fn (Action|ActionGroup $action): ActionView|GroupView|null => $action->toView(), $this->getActions())));

        return $actions === [] ? null : new GroupView($this->label ?? __('duo::ui.more'), $this->icon, $this->variant, $this->isJoined, $actions);
    }

    public function toHtml(): string
    {
        return $this->toView()?->toHtml() ?? '';
    }
}
