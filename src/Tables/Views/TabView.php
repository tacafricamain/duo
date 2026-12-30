<?php

declare(strict_types=1);

namespace Duo\Tables\Views;

/** One tab above a table, as a screen may see it. */
final readonly class TabView
{
    /** @param  string  $click  wire:click for the button that opens it */
    public function __construct(
        public string $name,
        public string $label,
        public ?string $icon,
        public ?string $badge,
        public string $badgeTone,
        public bool $isOpen,
        public string $click,
    ) {}
}
