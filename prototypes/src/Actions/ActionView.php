<?php

declare(strict_types=1);

namespace Duo\Prototypes\Actions;

use Illuminate\Support\HtmlString;

/** An action the user may run. A button only needs {{ $action->attributes() }} to work. */
final readonly class ActionView
{
    public function __construct(
        public string $name,
        public string $label,
        public bool $danger,
        private ?string $recordKey,
        private int $depth,
    ) {}

    public function attributes(): HtmlString
    {
        $key = match (true) {
            $this->recordKey === null => 'null',
            ctype_alnum($this->recordKey) => "'{$this->recordKey}'",
            default => e(json_encode($this->recordKey, JSON_THROW_ON_ERROR)),
        };

        // The island is named, so only the dialogs are drawn. The table isn't queried again.
        return new HtmlString("type=\"button\" data-duo-opens wire:island=\"dialogs\" wire:click=\"openDialog('".e($this->name)."',{$key},{$this->depth})\"");
    }
}
