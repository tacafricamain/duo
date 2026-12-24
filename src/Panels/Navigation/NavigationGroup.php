<?php

declare(strict_types=1);

namespace Duo\Panels\Navigation;

/** A heading in the menu with links below it. */
final class NavigationGroup
{
    private ?bool $collapsible = null;

    private bool $collapsed = false;

    private function __construct(public readonly string $label) {}

    public static function make(string $label): self
    {
        return new self($label);
    }

    public function collapsible(bool $collapsible = true): self
    {
        $this->collapsible = $collapsible;

        return $this;
    }

    /** Starts folded, until someone opens it. */
    public function collapsed(bool $collapsed = true): self
    {
        $this->collapsed = $collapsed;

        return $collapsed ? $this->collapsible() : $this;
    }

    public function isCollapsible(): ?bool
    {
        return $this->collapsible;
    }

    public function isCollapsed(): bool
    {
        return $this->collapsed;
    }
}
