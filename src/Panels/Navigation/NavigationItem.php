<?php

declare(strict_types=1);

namespace Duo\Panels\Navigation;

use Closure;
use Duo\Support\Symbol;
use Illuminate\Support\Traits\Conditionable;

/** A link in the menu, the bottom bar or the account menu. */
final class NavigationItem
{
    use Conditionable;

    /** @var string|Closure(): string */
    private string|Closure $url = '#';

    private Symbol|string $icon = Symbol::Description;

    private ?string $group = null;

    private ?string $parent = null;

    private int $sort = 0;

    /** @var string|int|Closure(): (string|int|null)|null */
    private string|int|Closure|null $badge = null;

    private string $badgeTone = 'error';

    /** @var bool|Closure(): bool */
    private bool|Closure $visible = true;

    /** @var Closure(): bool|null */
    private ?Closure $active = null;

    private bool $newTab = false;

    private bool $reload = false;

    /** @param  string|Closure(): string  $label */
    private function __construct(private readonly string|Closure $label) {}

    /** @param  string|Closure(): string  $label */
    public static function make(string|Closure $label): self
    {
        return new self($label);
    }

    /** @param  string|Closure(): string  $url */
    public function url(string|Closure $url, bool $newTab = false): self
    {
        $this->url = $url;
        $this->newTab = $newTab;

        return $this;
    }

    public function icon(Symbol|string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /** @param  string|null  $label The group's name */
    public function group(?string $label): self
    {
        $this->group = $label;

        return $this;
    }

    /** @param  string|null  $label The name of another link in the same group. This one is shown below it once either is open */
    public function parent(?string $label): self
    {
        $this->parent = $label;

        return $this;
    }

    /** Low numbers come first. */
    public function sort(int $sort): self
    {
        $this->sort = $sort;

        return $this;
    }

    /**
     * @param  string|int|Closure(): (string|int|null)|null  $badge  Such as the number of open orders. Null shows none
     * @param  'error'|'success'|'warning'|'primary'|'neutral'  $tone
     */
    public function badge(string|int|Closure|null $badge, string $tone = 'error'): self
    {
        $this->badge = $badge;
        $this->badgeTone = $tone;

        return $this;
    }

    /** @param  bool|Closure(): bool  $visible */
    public function visible(bool|Closure $visible): self
    {
        $this->visible = $visible;

        return $this;
    }

    /** @param  Closure(): bool  $active Decides whether this is where the visitor is. Without it, the address decides */
    public function activeWhen(Closure $active): self
    {
        $this->active = $active;

        return $this;
    }

    /** Loads the page again instead of changing it in place, for pages that aren't part of the panel. */
    public function reload(bool $reload = true): self
    {
        $this->reload = $reload;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label instanceof Closure ? ($this->label)() : $this->label;
    }

    public function getGroup(): ?string
    {
        return $this->group;
    }

    public function getParent(): ?string
    {
        return $this->parent;
    }

    public function getSort(): int
    {
        return $this->sort;
    }

    public function isVisible(): bool
    {
        return $this->visible instanceof Closure ? ($this->visible)() : $this->visible;
    }

    /** @param  list<Link>  $children */
    public function toLink(array $children = []): Link
    {
        $badge = $this->badge instanceof Closure ? ($this->badge)() : $this->badge;

        return new Link(
            label: $this->getLabel(),
            url: $this->url instanceof Closure ? ($this->url)() : $this->url,
            icon: $this->icon,
            badge: $badge === null ? null : (string) $badge,
            badgeTone: $this->badgeTone,
            newTab: $this->newTab,
            reload: $this->reload,
            active: $this->active === null ? null : ($this->active)(),
            children: $children,
        );
    }
}
