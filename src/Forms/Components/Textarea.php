<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Closure;
use Duo\Schemas\Components\Field;

/** Text of more than one line. The field grows with the text. */
final class Textarea extends Field
{
    protected string $view = 'duo::forms.textarea';

    private int $rows = 4;

    private int|Closure|null $maxLength = null;

    private bool $counts = false;

    /** The height to begin with, in lines. */
    public function rows(int $rows): static
    {
        $this->rows = $rows;

        return $this;
    }

    public function maxLength(int|Closure $length): static
    {
        $this->maxLength = $length;

        return $this->keep('max', $length);
    }

    public function minLength(int|Closure $length): static
    {
        return $this->keep('min', $length);
    }

    /** Shows how many letters there are, out of maxLength(). */
    public function characterCount(bool $counts = true): static
    {
        $this->counts = $counts;

        return $this;
    }

    protected function isTyped(): bool
    {
        return true;
    }

    public function read(mixed $value): mixed
    {
        // Browsers count a new line as one letter, but some send it as two.
        return is_string($value) && ($value = trim(str_replace("\r\n", "\n", $value))) === '' ? null : $value;
    }

    protected function getTypeRules(): array
    {
        return ['string'];
    }

    protected function inputAttributes(): array
    {
        return ['maxlength' => $this->evaluate($this->maxLength)];
    }

    protected function props(): array
    {
        return ['rows' => $this->rows, 'count' => $this->counts ? $this->evaluate($this->maxLength) ?? 0 : null];
    }
}
