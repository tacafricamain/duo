<?php

declare(strict_types=1);

namespace Duo\Support;

use BackedEnum;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class Options
{
    /**
     * Turns what a developer is likely to have into value => label.
     *
     * Takes an array, a collection (such as Doctor::pluck('name', 'id')) or the class name of a backed enum.
     * An array inside the array is a group. Enum cases are named by their label() method if they have one.
     *
     * @param  array<array-key, mixed>|Arrayable<array-key, mixed>|string  $options
     * @return array<array-key, mixed>
     */
    public static function from(array|Arrayable|string $options): array
    {
        if ($options instanceof Arrayable) {
            return $options->toArray();
        }

        if (is_array($options)) {
            return $options;
        }

        if (! is_subclass_of($options, BackedEnum::class)) {
            throw new InvalidArgumentException("[{$options}] is not a backed enum.");
        }

        $labels = [];

        foreach ($options::cases() as $case) {
            $labels[$case->value] = method_exists($case, 'label') ? $case->label() : Str::headline($case->name);
        }

        return $labels;
    }
}
