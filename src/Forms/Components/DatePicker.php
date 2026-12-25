<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Closure;
use DateTimeInterface;

/** A day. */
final class DatePicker extends DateField
{
    public function minDate(string|DateTimeInterface|Closure|null $date): static
    {
        return $this->setMin($date);
    }

    public function maxDate(string|DateTimeInterface|Closure|null $date): static
    {
        return $this->setMax($date);
    }

    /** @param  list<string|DateTimeInterface>|Closure  $dates  Days that can't be chosen */
    public function disabledDates(array|Closure $dates): static
    {
        return $this->setDisabledDates($dates);
    }

    protected function getType(): string
    {
        return 'date';
    }

    protected function getInputFormat(): string
    {
        return 'Y-m-d';
    }

    protected function getSavedFormat(): string
    {
        return 'Y-m-d';
    }
}
