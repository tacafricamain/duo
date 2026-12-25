<?php

declare(strict_types=1);

namespace Duo\Schemas;

use BackedEnum;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * A simple question about another field, such as "is the type a company?". It is data, not code, so the browser can
 * answer it without a request, and the server gives the same answer when it validates and saves.
 *
 * resources/ts/forms/conditions.ts has the other half. Change them together.
 */
final readonly class Condition
{
    private const array OPERATORS = ['=', '!=', '>', '>=', '<', '<=', 'filled'];

    /** @param  string|list<string>|null  $value */
    private function __construct(public string $field, public string $operator, public string|array|null $value) {}

    /**
     * visibleWhen('type', 'company'), visibleWhen('type', ['company', 'charity']), visibleWhen('amount', '>', 100), visibleWhen('wants_email').
     *
     * @param  list<mixed>  $arguments
     */
    public static function make(string $field, array $arguments): self
    {
        [$operator, $value] = match (count($arguments)) {
            0 => ['filled', null],
            1 => ['=', $arguments[0]],
            default => [$arguments[0], $arguments[1]],
        };

        if (! in_array($operator, self::OPERATORS, true)) {
            throw new InvalidArgumentException('Duo: a condition can compare with '.implode(', ', array_slice(self::OPERATORS, 0, -1)).'.');
        }

        return new self($field, $operator, $operator === 'filled' ? null : (is_array($value) ? array_map(self::text(...), array_values($value)) : self::text($value)));
    }

    public function isTrue(mixed $state): bool
    {
        $values = is_array($state) ? array_map(self::text(...), array_values($state)) : [self::text($state)];

        return match ($this->operator) {
            'filled' => array_filter($values, fn (string $value): bool => $value !== '') !== [],
            '=' => array_intersect($values, (array) $this->value) !== [],
            '!=' => array_intersect($values, (array) $this->value) === [],
            default => $values !== [] && $values[0] !== '' && $this->compare($values[0], ((array) $this->value)[0] ?? ''),
        };
    }

    private function compare(string $state, string $value): bool
    {
        // Dates are text such as 2026-03-14, which sorts as it should.
        $order = is_numeric($state) && is_numeric($value) ? (float) $state <=> (float) $value : strcmp($state, $value);

        return match ($this->operator) {
            '>' => $order > 0,
            '>=' => $order >= 0,
            '<' => $order < 0,
            default => $order <= 0,
        };
    }

    /** As the browser would write it. */
    private static function text(mixed $value): string
    {
        return match (true) {
            $value === null, $value === false => '',
            $value === true => '1',
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_scalar($value) => (string) $value,
            default => '',
        };
    }
}
