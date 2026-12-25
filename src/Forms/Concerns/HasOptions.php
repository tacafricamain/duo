<?php

declare(strict_types=1);

namespace Duo\Forms\Concerns;

use BackedEnum;
use Closure;
use Duo\Support\Options;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Validation\Rule;

/** For fields where people choose from a list. What they choose has to be on it, also if the browser says otherwise. */
trait HasOptions
{
    /** @var array<array-key, mixed>|Arrayable<array-key, mixed>|string|Closure */
    private array|Arrayable|string|Closure $options = [];

    /** @var array<array-key, string>|Closure */
    private array|Closure $descriptions = [];

    private ?Closure $disablesOption = null;

    /**
     * An array of value => label, a collection such as Doctor::pluck('name', 'id'), or the class of an enum.
     * An array inside the array is a group.
     *
     * @param  array<array-key, mixed>|Arrayable<array-key, mixed>|class-string<BackedEnum>|Closure  $options
     */
    public function options(array|Arrayable|string|Closure $options): static
    {
        $this->options = $options;

        return $this;
    }

    /**
     * A line below each option, by value. An enum can have them in a description() method.
     *
     * @param  array<array-key, string>|Closure  $descriptions
     */
    public function descriptions(array|Closure $descriptions): static
    {
        $this->descriptions = $descriptions;

        return $this;
    }

    /** @param  Closure  $when  Gets $value, and $label */
    public function disableOptionWhen(Closure $when): static
    {
        $this->disablesOption = $when;

        return $this;
    }

    /** @return array<array-key, mixed> */
    public function getOptions(): array
    {
        return $this->remember('options', fn (): array => Options::from($this->evaluate($this->options)));
    }

    /**
     * Without the groups.
     *
     * @return array<array-key, string>
     */
    public function getFlatOptions(): array
    {
        $flat = [];

        foreach ($this->getOptions() as $value => $label) {
            $flat += is_array($label) ? $label : [$value => (string) $label];
        }

        return $flat;
    }

    /** @return array<array-key, string> */
    protected function getDescriptions(): array
    {
        return (array) $this->evaluate($this->descriptions) + $this->fromEnum('description');
    }

    /** @return list<string> The values that can't be chosen now */
    protected function getDisabledOptions(): array
    {
        if ($this->disablesOption === null) {
            return [];
        }

        $disabled = [];

        foreach ($this->getFlatOptions() as $value => $label) {
            if ($this->evaluate($this->disablesOption, ['value' => $value, 'label' => $label])) {
                $disabled[] = (string) $value;
            }
        }

        return $disabled;
    }

    /**
     * What each case of an enum says about itself.
     *
     * @return array<array-key, mixed>
     */
    protected function fromEnum(string $method): array
    {
        $options = $this->evaluate($this->options);
        $found = [];

        if (is_string($options) && is_subclass_of($options, BackedEnum::class) && method_exists($options, $method)) {
            foreach ($options::cases() as $case) {
                $found[$case->value] = $case->{$method}();
            }
        }

        return $found;
    }

    public function read(mixed $value): mixed
    {
        return match (true) {
            is_array($value) => array_map(self::readOption(...), array_values($value)),
            default => self::readOption($value),
        };
    }

    /** PHP turns "5" into 5 when it is the key of an array, so the chosen value does the same. */
    private static function readOption(mixed $value): mixed
    {
        if ($value === '' || $value === null) {
            return null;
        }

        return is_string($value) ? array_key_first([$value => true]) : $value;
    }

    /** Whether more than one can be chosen. */
    public function isMultiple(): bool
    {
        return false;
    }

    public function show(mixed $value): mixed
    {
        $value = parent::show($value);

        // The browser compares with the text in the HTML.
        $text = fn (mixed $item): mixed => is_int($item) || is_float($item) ? (string) $item : (is_bool($item) ? (string) (int) $item : $item);

        return $this->isMultiple() ? array_values(array_map($text, (array) $value)) : $text($value);
    }

    public function accepts(mixed $value): bool
    {
        if (! $this->isMultiple()) {
            return parent::accepts($value);
        }

        return is_array($value) && count($value) <= 5000 && array_filter($value, fn (mixed $item): bool => ! is_scalar($item)) === [];
    }

    public function getText(): string
    {
        $labels = $this->getLabelsFor((array) $this->getState());

        return implode(', ', $labels);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, string>
     */
    protected function getLabelsFor(array $values): array
    {
        return array_intersect_key($this->getFlatOptions(), array_flip(array_filter($values, fn (mixed $value): bool => is_int($value) || is_string($value))));
    }

    protected function getTypeRules(): array
    {
        return $this->isMultiple() ? ['array'] : $this->getChoiceRules();
    }

    protected function getItemRules(): array
    {
        return $this->isMultiple() ? $this->getChoiceRules() : [];
    }

    /** @return list<mixed> */
    protected function getChoiceRules(): array
    {
        return [Rule::in(array_diff(array_map(strval(...), array_keys($this->getFlatOptions())), $this->getDisabledOptions()))];
    }
}
