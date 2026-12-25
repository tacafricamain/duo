<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Closure;
use DateTimeInterface;

/** A day and a time. Saved in the time zone of the app, and shown in the one you give. */
final class DateTimePicker extends DateField
{
    /** The time zone of whoever fills in the form, such as "Africa/Lagos". */
    public function timezone(string|Closure|null $timezone): static
    {
        return $this->setTimezone($timezone);
    }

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

    /** The minutes between the times in the list. Others can still be typed. It is 30 unless you say so. */
    public function minutesStep(int $minutes): static
    {
        return $this->setMinutes($minutes);
    }

    public function seconds(bool $seconds = true): static
    {
        $this->hasSeconds = $seconds;

        return $this;
    }

    protected function hasTimezone(): bool
    {
        return true;
    }

    protected function getType(): string
    {
        return 'datetime-local';
    }

    protected function getInputFormat(): string
    {
        return $this->hasSeconds ? 'Y-m-d\TH:i:s' : 'Y-m-d\TH:i';
    }

    protected function getSavedFormat(): string
    {
        return 'Y-m-d H:i:s';
    }
}
