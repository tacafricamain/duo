<?php

declare(strict_types=1);

namespace Duo\Actions;

/** Finds an action by its name, also in groups. */
final class Finder
{
    /** @param  iterable<mixed>  $items */
    public static function find(iterable $items, string $name): ?Action
    {
        foreach ($items as $item) {
            if ($item instanceof ActionGroup) {
                $item = self::find($item->getActions(), $name);
            }

            if ($item instanceof Action && $item->getName() === $name) {
                return $item;
            }
        }

        return null;
    }
}
