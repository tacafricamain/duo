<?php

declare(strict_types=1);

namespace Duo\Forms\Concerns;

/** True or false. */
trait IsYesOrNo
{
    protected function setUp(): void
    {
        // Neither on nor off is not something the browser can show.
        $this->canBeOptional = false;
        $this->default(false);
    }

    public function show(mixed $value): bool
    {
        return (bool) parent::show($value);
    }

    public function read(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOL);
    }

    /** Required means that it has to be on, as in "I accept the terms". */
    protected function getRequiredRule(): string
    {
        return 'accepted';
    }

    public function getText(): string
    {
        return $this->getState() ? __('duo::forms.yes') : __('duo::forms.no');
    }
}
