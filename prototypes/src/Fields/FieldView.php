<?php

declare(strict_types=1);

namespace Duo\Prototypes\Fields;

use Duo\Prototypes\Actions\ActionView;

final readonly class FieldView
{
    /** @param array<array-key, string> $options */
    public function __construct(
        public string $name,
        public string $type,
        public string $label,
        public string $path,
        public string $id,
        public bool $required,
        public array $options,
        public ?string $error,
        public ?ActionView $createAction,
    ) {}
}
