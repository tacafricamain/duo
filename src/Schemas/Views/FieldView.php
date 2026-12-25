<?php

declare(strict_types=1);

namespace Duo\Schemas\Views;

use Duo\Ui\Attributes;
use Illuminate\View\ComponentAttributeBag;

/** One field, as a screen may see it. */
class FieldView extends ComponentView
{
    /** For the control itself: `<input {{ $field->attributes }}>`. Has wire:model, the id, and settings such as maxlength. */
    public readonly ComponentAttributeBag $attributes;

    /**
     * @param  string  $name  As in TextInput::make('name')
     * @param  string  $path  For wire:model
     * @param  bool  $optional  Whether to say so beside the label
     * @param  list<string>  $rules  The rules that can be written as text, such as "max:120"
     * @param  mixed  $state  The current value
     * @param  bool  $drawsState  Whether the HTML has the value in it, instead of leaving that to wire:model
     * @param  bool  $canBecomeOptional  Whether it says so once the browser finds that it isn't required any more
     * @param  array<string, mixed>  $parent
     * @param  array<string, mixed>  $input
     */
    public function __construct(
        public readonly string $name,
        public readonly string $path,
        public readonly ?string $label,
        public readonly ?string $hint,
        public readonly ?string $error,
        public readonly bool $required,
        public readonly bool $optional,
        public readonly bool $disabled,
        public readonly bool $readOnly,
        public readonly array $rules,
        public readonly mixed $state,
        private readonly bool $drawsState,
        private readonly bool $canBecomeOptional,
        array $input,
        array $parent,
    ) {
        parent::__construct(...$parent);

        $this->attributes = Attributes::make($input);
    }

    protected function variables(): array
    {
        return [...parent::variables(), 'field' => $this];
    }

    protected function getBrowserRules(): array
    {
        return [...parent::getBrowserRules(), ...($this->canBecomeOptional ? ['optional' => '('.__('duo::ui.optional').')'] : [])];
    }

    protected function look(): array
    {
        return [$this->label, $this->hint, $this->error, $this->optional, $this->attributes->getAttributes(), $this->drawsState ? $this->state : null];
    }
}
