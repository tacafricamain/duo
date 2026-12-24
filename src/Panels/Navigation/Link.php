<?php

declare(strict_types=1);

namespace Duo\Panels\Navigation;

use Duo\Support\Symbol;

/** A link as this visitor sees it, ready to be drawn. */
final readonly class Link
{
    /**
     * @param  bool|null  $active  Null when the address decides
     * @param  list<self>  $children
     */
    public function __construct(
        public string $label,
        public string $url,
        public Symbol|string $icon,
        public ?string $badge = null,
        public string $badgeTone = 'error',
        public bool $newTab = false,
        public bool $reload = false,
        public ?bool $active = null,
        public array $children = [],
    ) {}

    /** Whether this link or one below it is where the visitor is. */
    public function isOpen(): bool
    {
        foreach ($this->children as $child) {
            if ($child->active === true) {
                return true;
            }
        }

        return $this->active === true;
    }

    /** @param  list<self>  $children */
    public function with(bool $active, array $children): self
    {
        return new self($this->label, $this->url, $this->icon, $this->badge, $this->badgeTone, $this->newTab, $this->reload, $active, $children);
    }
}
