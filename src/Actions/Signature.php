<?php

declare(strict_types=1);

namespace Duo\Actions;

use Duo\Support\ComponentName;

/**
 * What a button carries: the key of its record, and its arguments. Both are signed for this user and this action, so
 * a button can only be about something that the page showed them.
 */
final class Signature
{
    /** @param  array<string, mixed>  $arguments */
    public static function sign(Place $place, string $action, ?string $key, array $arguments): string
    {
        return self::signPath($place->livewire, $place->pathOf($action), $key, $arguments);
    }

    /**
     * @internal
     *
     * @param  array<string, mixed>  $arguments
     */
    public static function signPath(object $livewire, string $path, ?string $key, array $arguments): string
    {
        $details = rtrim(strtr(base64_encode(json_encode($arguments === [] ? [$key] : [$key, $arguments], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');

        return $details.'.'.self::hash($livewire, $path, $details);
    }

    /** @return array{string|null, array<string, mixed>}|null Null if someone made it up */
    public static function read(object $livewire, string $path, string $signed): ?array
    {
        [$details, $hash] = [...explode('.', $signed, 2), ''];

        if (! hash_equals(self::hash($livewire, $path, $details), $hash)) {
            return null;
        }

        [$key, $arguments] = [...json_decode((string) base64_decode(strtr($details, '-_', '+/'), true), true, flags: JSON_THROW_ON_ERROR), []];

        return [$key, $arguments];
    }

    private static function hash(object $livewire, string $path, string $details): string
    {
        return substr(hash_hmac('sha256', implode('|', [ComponentName::of($livewire), $path, (string) auth()->id(), $details]), (string) config('app.key')), 0, 24);
    }
}
