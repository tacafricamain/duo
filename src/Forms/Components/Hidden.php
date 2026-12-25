<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Duo\Schemas\Components\Field;

/**
 * A value that isn't on the page. PHP fills it in, and the browser can't change it, so it is safe for something like
 * the id of who made the record.
 */
final class Hidden extends Field
{
    protected string $view = 'duo::forms.hidden';

    protected bool $canBeOptional = false;

    private bool $changeable = false;

    /** Lets a script on the page set it. Check it like any other value. */
    public function changeableInBrowser(bool $changeable = true): static
    {
        $this->changeable = $changeable;

        return $this;
    }

    public function isEditable(): bool
    {
        return $this->changeable && parent::isEditable();
    }

    public function accepts(mixed $value): bool
    {
        return true;
    }

    /** @internal */
    public function isInSummary(): bool
    {
        return false;
    }
}
