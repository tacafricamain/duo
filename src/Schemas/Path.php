<?php

declare(strict_types=1);

namespace Duo\Schemas;

/** Where a value is: `data.address.city`. */
final class Path
{
    /** @param  string  $root  Where names that start with / begin */
    public static function join(string $base, string $name, string $root = ''): string
    {
        if (str_starts_with($name, '/')) {
            $base = $root;
            $name = substr($name, 1);
        }

        while (str_starts_with($name, '../')) {
            $base = str_contains($base, '.') ? substr($base, 0, (int) strrpos($base, '.')) : '';
            $name = substr($name, 3);
        }

        return trim("{$base}.{$name}", '.');
    }
}
