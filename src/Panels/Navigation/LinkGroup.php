<?php

declare(strict_types=1);

namespace Duo\Panels\Navigation;

/** Part of the menu as this visitor sees it, ready to be drawn. */
final readonly class LinkGroup
{
    /** @param  non-empty-list<Link>  $links */
    public function __construct(
        public ?string $label,
        public array $links,
        public bool $collapsible = false,
        public bool $collapsed = false,
    ) {}

    public function isOpen(): bool
    {
        foreach ($this->links as $link) {
            if ($link->isOpen()) {
                return true;
            }
        }

        return false;
    }
}
