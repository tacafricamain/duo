<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Duo\Forms\Concerns\IsYesOrNo;
use Duo\Schemas\Components\Field;

/** A switch, for something that is on or off. */
final class Toggle extends Field
{
    use IsYesOrNo;

    protected string $view = 'duo::forms.toggle';

    private bool $atEnd = false;

    /** Puts the switch at the end of the line, as in the settings of a phone. */
    public function atEnd(bool $atEnd = true): static
    {
        $this->atEnd = $atEnd;

        return $this;
    }

    protected function props(): array
    {
        return ['atEnd' => $this->atEnd];
    }
}
