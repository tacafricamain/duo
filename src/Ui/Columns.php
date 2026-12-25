<?php

declare(strict_types=1);

namespace Duo\Ui;

use Illuminate\View\ComponentAttributeBag;
use InvalidArgumentException;

/** Turns columns such as 2 or ['md' => 2, 'xl' => 4] into what resources/css/containers.css understands. */
final class Columns
{
    /** From narrow to wide. The first is a phone. */
    private const array SIZES = ['default', 'sm', 'md', 'lg', 'xl'];

    /** @param  int|array<string, int>  $columns */
    public static function grid(int|array $columns): ComponentAttributeBag
    {
        return self::attributes('columns', $columns);
    }

    /**
     * @param  int|string|array<string, int|string>|null  $span
     * @param  int|array<string, int>|null  $start
     */
    public static function place(int|string|array|null $span, int|array|null $start): ComponentAttributeBag
    {
        if ($span === 'full' && $start === null) {
            return new ComponentAttributeBag(['class' => 'is-full']);
        }

        $attributes = self::attributes('span', $span ?? 1);

        if ($start !== null) {
            $start = self::attributes('start', $start);
            $attributes = $attributes->class(['has-start', (string) $start->get('class')])->style((string) $start->get('style'));
        }

        return $attributes;
    }

    /** @param  int|string|array<string, int|string>  $value */
    private static function attributes(string $name, int|string|array $value): ComponentAttributeBag
    {
        if (! is_array($value)) {
            return new ComponentAttributeBag(['style' => "--duo-{$name}: ".self::number($value)]);
        }

        if (array_diff(array_keys($value), self::SIZES) !== []) {
            throw new InvalidArgumentException('Duo: the screen sizes for columns are '.implode(', ', self::SIZES).'.');
        }

        // Each grid has all sizes, so that it never takes one from the grid around it.
        $style = [];
        $current = 1;

        foreach (self::SIZES as $size) {
            $current = $value[$size] ?? $current;
            $style[] = "--duo-{$name}-{$size}: ".self::number($current);
        }

        return new ComponentAttributeBag(['class' => ['columns' => 'has-columns', 'span' => 'has-spans', 'start' => 'has-starts'][$name] ?? '', 'style' => implode('; ', $style)]);
    }

    /** "full" is more than any grid has. The stylesheet stops at the edge. */
    private static function number(int|string $value): int
    {
        return $value === 'full' ? 99 : max(1, (int) $value);
    }
}
