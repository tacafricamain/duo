<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Closure;
use DateTimeInterface;
use Duo\Schemas\Components\Field;

/** What date, time and date-time have in common. */
abstract class DateField extends Field
{
    protected string $view = 'duo::forms.date';

    private string|Closure|null $timezone = null;

    private ?string $format = null;

    private ?string $locale = null;

    private string|DateTimeInterface|Closure|null $min = null;

    private string|DateTimeInterface|Closure|null $max = null;

    /** @var list<string|DateTimeInterface>|Closure */
    private array|Closure $disabledDates = [];

    private int $minutes = 30;

    protected bool $hasSeconds = false;

    /** The type="" of the input. */
    abstract protected function getType(): string;

    /** What the browser sends and shows. */
    abstract protected function getInputFormat(): string;

    abstract protected function getSavedFormat(): string;

    /** How it is saved, if not as the database expects it. */
    public function format(string $format): static
    {
        $this->format = $format;

        return $this;
    }

    /** The language of the calendar, such as "fr". It is that of the app unless you say so. */
    public function locale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    /** @param  string|DateTimeInterface|Closure|null  $date  A date, or anything strtotime() understands, such as "today" */
    protected function setMin(string|DateTimeInterface|Closure|null $date): static
    {
        $this->min = $date;

        return $this;
    }

    protected function setMax(string|DateTimeInterface|Closure|null $date): static
    {
        $this->max = $date;

        return $this;
    }

    protected function setTimezone(string|Closure|null $timezone): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    /** @param  list<string|DateTimeInterface>|Closure  $dates */
    protected function setDisabledDates(array|Closure $dates): static
    {
        $this->disabledDates = $dates;

        return $this;
    }

    protected function setMinutes(int $minutes): static
    {
        $this->minutes = $minutes;

        return $this;
    }

    private function getTimezone(): string
    {
        return $this->evaluate($this->timezone) ?? $this->getAppTimezone();
    }

    private function getAppTimezone(): string
    {
        return (string) config('app.timezone', 'UTC');
    }

    /** From the record to the browser, in the time zone of the person who looks at it. */
    public function show(mixed $value): mixed
    {
        $date = $this->parse($value, $this->getAppTimezone());

        return $date?->setTimezone($this->hasTimezone() ? $this->getTimezone() : $this->getAppTimezone())->format($this->getInputFormat());
    }

    /** From the browser to the record, in the time zone of the app. */
    public function read(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = $this->parse($value, $this->hasTimezone() ? $this->getTimezone() : $this->getAppTimezone());

        // Left as it is, the rule "date" can say that it is wrong.
        return $date?->setTimezone($this->getAppTimezone())->format($this->format ?? $this->getSavedFormat()) ?? $value;
    }

    /** A birthday is the same day everywhere, so only a date with a time moves between time zones. */
    protected function hasTimezone(): bool
    {
        return false;
    }

    private function parse(mixed $value, string $timezone): ?CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, $timezone);
        } catch (InvalidFormatException) {
            return null;
        }
    }

    private function getLimit(string|DateTimeInterface|Closure|null $limit): ?CarbonImmutable
    {
        return $this->parse($this->evaluate($limit), $this->getAppTimezone());
    }

    protected function getTypeRules(): array
    {
        $format = $this->format ?? $this->getSavedFormat();
        // Laravel's "date" wants a day in it.
        $rules = [$this->format === null && $this->getType() !== 'time' ? 'date' : "date_format:{$format}"];

        foreach (['after_or_equal' => $this->min, 'before_or_equal' => $this->max] as $rule => $limit) {
            if ($date = $this->getLimit($limit)) {
                $rules[] = "{$rule}:{$date->format($format)}";
            }
        }

        $disabled = $this->getDisabledDates();

        if ($disabled !== []) {
            $rules[] = function (string $attribute, mixed $value, Closure $fail) use ($disabled): void {
                if (in_array(substr((string) $this->show($value), 0, 10), $disabled, true)) {
                    $fail('duo::forms.date_taken')->translate();
                }
            };
        }

        return $rules;
    }

    /** @return list<string> */
    private function getDisabledDates(): array
    {
        $dates = array_map(fn (string|DateTimeInterface $date): ?string => $this->parse($date, $this->getAppTimezone())?->format('Y-m-d'), (array) $this->evaluate($this->disabledDates));

        return array_values(array_filter($dates));
    }

    public function getText(): string
    {
        $date = $this->parse($this->show($this->getState()), $this->getTimezone());

        return $date === null ? '' : $date->settings(['locale' => $this->locale ?? app()->getLocale()])->isoFormat(['date' => 'LL', 'time' => 'LT'][$this->getType()] ?? 'LLL');
    }

    protected function inputAttributes(): array
    {
        $show = fn (string|DateTimeInterface|Closure|null $limit): mixed => ($date = $this->getLimit($limit)) === null ? null : $this->show($date);

        return ['min' => $show($this->min), 'max' => $show($this->max), 'step' => $this->hasSeconds ? 1 : ($this->getType() === 'date' || $this->minutes === 30 ? null : $this->minutes * 60)];
    }

    protected function props(): array
    {
        return ['type' => $this->getType(), 'locale' => $this->locale, 'disabledDates' => $this->getDisabledDates()];
    }
}
