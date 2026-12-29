<?php

declare(strict_types=1);

namespace Duo\Actions;

use InvalidArgumentException;

/** Keys that press a button: "mod+s", in which mod is Ctrl, or Command on a Mac. */
final class Shortcut
{
    /** In the order that resources/ts/keys.ts writes them. */
    private const array HELPERS = ['mod', 'alt', 'shift'];

    public static function clean(string $keys): string
    {
        $parts = array_map(trim(...), explode('+', strtolower($keys)));
        $key = array_pop($parts);

        if ($key === '' || str_contains($key, ' ') || array_diff($parts, self::HELPERS) !== []) {
            throw new InvalidArgumentException("Duo: \"{$keys}\" can't be a shortcut. Write a key, with mod, alt or shift in front if you like: \"mod+s\", \"shift+n\", \"delete\".");
        }

        return implode('+', [...array_intersect(self::HELPERS, $parts), $key]);
    }

    /**
     * For aria-keyshortcuts, which knows no "mod".
     *
     * @param  list<string>  $shortcuts
     */
    public static function describe(array $shortcuts): string
    {
        $names = [];

        foreach ($shortcuts as $keys) {
            $written = implode('+', array_map(ucfirst(...), explode('+', $keys)));
            $names = [...$names, ...(str_starts_with($written, 'Mod+') ? ['Control'.substr($written, 3), 'Meta'.substr($written, 3)] : [$written])];
        }

        return implode(' ', $names);
    }
}
