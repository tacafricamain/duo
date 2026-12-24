<?php

declare(strict_types=1);

namespace Duo\Prototypes\Tables\View;

final readonly class FilterView
{
    /** @param array<string, string> $options */
    public function __construct(
        public string $name,
        public string $label,
        public array $options,
        public ?string $value,
    ) {}
}
