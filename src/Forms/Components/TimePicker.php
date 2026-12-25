<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Closure;
use DateTimeInterface;

/** A time of day. */
final class TimePicker extends DateField
{
    public function minTime(string|DateTimeInterface|Closure|null $time): static
    {
        return $this->setMin($time);
    }

    public function maxTime(string|DateTimeInterface|Closure|null $time): static
    {
        return $this->setMax($time);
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

    protected function getType(): string
    {
        return 'time';
    }

    protected function getInputFormat(): string
    {
        return $this->hasSeconds ? 'H:i:s' : 'H:i';
    }

    protected function getSavedFormat(): string
    {
        return 'H:i:s';
    }
}
