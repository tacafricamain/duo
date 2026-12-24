<?php

declare(strict_types=1);

namespace Duo\Prototypes\Tables\View;

final readonly class ColumnView
{
    /** @param 'ascending'|'descending'|null $sorted */
    public function __construct(
        public string $name,
        public string $label,
        public bool $sortable,
        public ?string $sorted,
        public ?string $role,
    ) {}
}
