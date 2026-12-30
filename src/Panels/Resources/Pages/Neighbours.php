<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Pages;

use Duo\Panels\Resources\Resource;

/**
 * Which records somebody saw last in a list, in their order. So a page about one of them can lead to the next one.
 *
 * @internal
 */
final class Neighbours
{
    /**
     * @param  class-string<Resource>  $resource
     * @param  array<string, string>  $parents
     */
    private static function key(string $resource, array $parents): string
    {
        return 'duo.records.'.hash('xxh128', implode('|', [$resource, ...$parents]));
    }

    /**
     * @param  class-string<Resource>  $resource
     * @param  array<string, string>  $parents
     * @param  list<string>  $keys
     */
    public static function remember(string $resource, array $parents, array $keys): void
    {
        session([self::key($resource, $parents) => $keys]);
    }

    /**
     * @param  class-string<Resource>  $resource
     * @param  array<string, string>  $parents
     * @return array{string|null, string|null} The one before it, and the one after it
     */
    public static function of(string $resource, array $parents, string $key): array
    {
        $keys = array_values((array) session(self::key($resource, $parents), []));
        $place = array_search($key, $keys, true);

        return $place === false ? [null, null] : [$keys[$place - 1] ?? null, $keys[$place + 1] ?? null];
    }
}
