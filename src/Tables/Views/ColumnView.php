<?php

declare(strict_types=1);

namespace Duo\Tables\Views;

/** One column, as a screen may see it. */
final readonly class ColumnView
{
    /**
     * @param  'start'|'center'|'end'  $align
     * @param  string|null  $group  The heading above this one and those beside it
     * @param  'primary'|'secondary'|'status'|'extra'|null  $role  What it is in the list on a phone. Null if it isn't in there
     * @param  'asc'|'desc'|null  $sorted  Which way the records are sorted by it now
     * @param  string|null  $sortClick  wire:click for the button that sorts by it. Null if that isn't possible
     * @param  string|null  $searchPath  wire:model for its own search field. Null if it has none
     * @param  string  $class  For the cells
     */
    public function __construct(
        public string $name,
        public string $label,
        public string $align,
        public ?string $width,
        public ?string $tooltip,
        public ?string $group,
        public ?string $role,
        public ?string $sorted,
        public ?string $sortClick,
        public ?string $searchPath,
        public string $class,
    ) {}

    /** For aria-sort. */
    public function getOrder(): string
    {
        return match ($this->sorted) {
            'asc' => 'ascending',
            'desc' => 'descending',
            null => 'none',
        };
    }
}
