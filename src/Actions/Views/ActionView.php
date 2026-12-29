<?php

declare(strict_types=1);

namespace Duo\Actions\Views;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\View\ComponentAttributeBag;

/**
 * One action, as a screen may see it. Print it to get Duo's own look, or write your own HTML:
 *
 *     <button type="button" {{ $action->attributes }}>{{ $action->label }}</button>
 */
final class ActionView implements Htmlable
{
    /**
     * @param  'button'|'icon-button'|'link'|'chip'  $shape
     * @param  string|null  $tooltip  If the action is refused, this is the reason
     * @param  bool|null  $isPressed  Null if it isn't a switch
     * @param  ComponentAttributeBag  $attributes  What makes it work: wire:click and the keyboard shortcut
     */
    public function __construct(
        public readonly string $name,
        public readonly string $label,
        public readonly ?string $icon,
        public readonly ?string $iconEnd,
        public readonly ?string $pressedIcon,
        public readonly string $shape,
        public readonly string $variant,
        public readonly bool $isDanger,
        public readonly string $size,
        public readonly string|int|null $badge,
        public readonly string $badgeTone,
        public readonly ?string $tooltip,
        public readonly ?string $url,
        public readonly bool $opensNewTab,
        public readonly bool $isDisabled,
        public readonly ?bool $isPressed,
        public readonly ComponentAttributeBag $attributes,
    ) {}

    public function toHtml(): string
    {
        return $this->draw('button');
    }

    /** As one of the lines in a menu. */
    public function toMenuItem(): string
    {
        return $this->draw('menu-item');
    }

    private function draw(string $view): string
    {
        /** @var view-string $name */
        $name = "duo::actions.{$view}";

        return trim(view($name, ['action' => $this])->render());
    }

    /**
     * Different whenever it would look different.
     *
     * @internal
     */
    public function fingerprint(): string
    {
        return (string) json_encode([...get_object_vars($this), 'attributes' => $this->attributes->getAttributes()]);
    }
}
