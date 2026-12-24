<?php

declare(strict_types=1);

namespace Duo\Prototypes\Actions;

use Duo\Prototypes\Fields\FieldView;

final readonly class DialogView
{
    /** @param list<FieldView> $fields */
    public function __construct(
        public string $id,
        public int $depth,
        public string $title,
        public ?string $text,
        public string $submitLabel,
        public bool $danger,
        public array $fields,
        public bool $isTop,
    ) {}
}
