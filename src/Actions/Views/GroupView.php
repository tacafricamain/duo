<?php

declare(strict_types=1);

namespace Duo\Actions\Views;

use Illuminate\Contracts\Support\Htmlable;

/** Actions that belong together, as a screen may see them. */
final class GroupView implements Htmlable
{
    /**
     * @param  string|null  $variant  How the button looks that opens the menu. Null if it is only an icon
     * @param  bool  $isJoined  Buttons beside each other, instead of a menu
     * @param  list<ActionView|GroupView>  $actions
     */
    public function __construct(
        public readonly string $label,
        public readonly ?string $icon,
        public readonly ?string $variant,
        public readonly bool $isJoined,
        public readonly array $actions,
    ) {}

    public function toHtml(): string
    {
        return trim(view('duo::actions.group', ['group' => $this])->render());
    }

    /** As a part of another menu. */
    public function toMenuItem(): string
    {
        return '<hr>'.implode('', array_map(fn (ActionView|GroupView $action): string => $action->toMenuItem(), $this->actions)).'<hr>';
    }

    /** @internal */
    public function fingerprint(): string
    {
        return $this->label.$this->icon.$this->variant.implode('', array_map(fn (ActionView|GroupView $action): string => $action->fingerprint(), $this->actions));
    }
}
