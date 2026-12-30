<?php

declare(strict_types=1);

namespace Duo\Actions\Concerns;

use Closure;
use Duo\Actions\Shortcut;
use Duo\Schemas\Components\Field;
use Duo\Support\Symbol;
use Duo\Support\Url;
use Illuminate\Support\Str;

/** What the button looks like, and what a click does if that needs no PHP. */
trait HasLook
{
    private string|Closure|null $label = null;

    private Symbol|string|Closure|null $icon = null;

    private Symbol|string|Closure|null $iconEnd = null;

    /** @var 'button'|'icon-button'|'link'|'chip'|null */
    private ?string $shape = null;

    private ?string $variant = null;

    private bool|Closure $danger = false;

    private string $size = 'md';

    private string|int|Closure|null $badge = null;

    private string $badgeTone = 'error';

    private string|Closure|null $tooltip = null;

    /** @var list<string> */
    private array $shortcuts = [];

    private bool|Closure|null $pressed = null;

    private Symbol|string|null $pressedIcon = null;

    private string|Closure|null $url = null;

    private bool $newTab = false;

    private ?string $event = null;

    /** @var array<string, mixed>|Closure */
    private array|Closure $detail = [];

    private ?string $optimistic = null;

    /** @var array<string, mixed>|Closure */
    private array|Closure $extraAttributes = [];

    /** Without one, the label is made from the name: "sendInvoice" becomes "Send invoice". */
    public function label(string|Closure $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function icon(Symbol|string|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /** An icon after the label. */
    public function iconEnd(Symbol|string|Closure|null $icon): static
    {
        $this->iconEnd = $icon;

        return $this;
    }

    // --- As what it is drawn. In the menu of a group every action is an item of the menu.

    /** @param  'filled'|'tonal'|'outlined'|'text'  $variant  How much it stands out. Use "filled" for the main thing to do on a page */
    public function button(string $variant = 'filled'): static
    {
        $this->shape = 'button';
        $this->variant = $variant;

        return $this;
    }

    /** Only the icon. The label is its tooltip, and what screen readers say. */
    public function iconButton(): static
    {
        $this->shape = 'icon-button';

        return $this;
    }

    public function link(): static
    {
        $this->shape = 'link';

        return $this;
    }

    public function chip(): static
    {
        $this->shape = 'chip';

        return $this;
    }

    /** Red, for something that can't be undone easily. */
    public function danger(bool|Closure $danger = true): static
    {
        $this->danger = $danger;

        return $this;
    }

    /** @param  'sm'|'md'|'lg'  $size */
    public function size(string $size): static
    {
        $this->size = $size;

        return $this;
    }

    /**
     * A small number or word on it, such as how many there are. Null shows none.
     *
     * @param  'error'|'success'|'warning'|'primary'|'neutral'  $tone
     */
    public function badge(string|int|Closure|null $badge, string $tone = 'error'): static
    {
        $this->badge = $badge;
        $this->badgeTone = $tone;

        return $this;
    }

    public function tooltip(string|Closure|null $tooltip): static
    {
        $this->tooltip = $tooltip;

        return $this;
    }

    /** @param  string  ...$keys  Keys that press it: "mod+s", in which mod is Ctrl, or Command on a Mac */
    public function shortcut(string ...$keys): static
    {
        $this->shortcuts = array_map(Shortcut::clean(...), array_values($keys));

        return $this;
    }

    /** Makes it a switch, such as a star, that is on or off. The icon can be another one while it is on. */
    public function pressed(bool|Closure $pressed, Symbol|string|null $icon = null): static
    {
        $this->pressed = $pressed;
        $this->pressedIcon = $icon;

        return $this;
    }

    /**
     * More HTML attributes for the button.
     *
     * @param  array<string, mixed>|Closure  $attributes
     */
    public function extraAttributes(array|Closure $attributes): static
    {
        $this->extraAttributes = $attributes;

        return $this;
    }

    // --- What a click does without PHP

    /** Makes it a link. */
    public function url(string|Closure|null $url, bool $newTab = false): static
    {
        $this->url = $url;
        $this->newTab = $newTab;

        return $this;
    }

    /**
     * Sends an event in the browser. A Livewire component hears it with #[On('...')], and JavaScript with addEventListener.
     *
     * @param  array<string, mixed>|Closure  $detail
     */
    public function dispatch(string $event, array|Closure $detail = []): static
    {
        $this->event = $event;
        $this->detail = $detail;

        return $this;
    }

    /**
     * Shows the result before the server has answered. If the server refuses, the page goes back to what it was, with a message.
     *
     * @param  string|null  $hides  Something around the button that disappears, as a CSS selector such as "li". Without it, pressed() switches
     */
    public function optimistic(?string $hides = null): static
    {
        $this->optimistic = $hides ?? '';

        return $this;
    }

    // --- Asking

    public function getLabel(): string
    {
        return (string) ($this->evaluate($this->label) ?? $this->getDefaultLabel());
    }

    protected function getDefaultLabel(): string
    {
        return Str::ucfirst(str_replace(['_', '-'], ' ', Str::snake($this->getName())));
    }

    public function getIcon(): ?string
    {
        return self::nameOf($this->evaluate($this->icon));
    }

    public function getIconEnd(): ?string
    {
        return self::nameOf($this->evaluate($this->iconEnd));
    }

    protected function getPressedIcon(): ?string
    {
        return self::nameOf($this->pressedIcon);
    }

    private static function nameOf(Symbol|string|null $icon): ?string
    {
        return $icon instanceof Symbol ? $icon->value : $icon;
    }

    /** @return 'button'|'icon-button'|'link'|'chip' */
    protected function getShape(): string
    {
        $place = $this->getPlace();

        return $this->shape ?? ($this->icon !== null && ($place?->prefersIcons || $place?->getComponent() instanceof Field) ? 'icon-button' : 'button');
    }

    protected function getVariant(): string
    {
        return $this->variant ?? $this->getPlace()?->getVariant() ?? $this->getDefaultVariant();
    }

    protected function getDefaultVariant(): string
    {
        return 'filled';
    }

    public function isDanger(): bool
    {
        return (bool) $this->evaluate($this->danger);
    }

    protected function getSize(): string
    {
        return $this->size;
    }

    public function getBadge(): string|int|null
    {
        return $this->evaluate($this->badge);
    }

    protected function getBadgeTone(): string
    {
        return $this->badgeTone;
    }

    public function getTooltip(): ?string
    {
        return $this->evaluate($this->tooltip);
    }

    /** @return list<string> */
    protected function getShortcuts(): array
    {
        return $this->shortcuts;
    }

    protected function isPressed(): ?bool
    {
        return $this->pressed === null ? null : (bool) $this->evaluate($this->pressed);
    }

    public function getUrl(): ?string
    {
        return Url::safe($this->evaluate($this->url));
    }

    protected function opensNewTab(): bool
    {
        return $this->newTab;
    }

    /** @return array<string, mixed>|Closure */
    protected function getExtraAttributes(): array|Closure
    {
        return $this->extraAttributes;
    }
}
