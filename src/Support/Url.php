<?php

declare(strict_types=1);

namespace Duo\Support;

/** Addresses for links. They can come from a record, and so from anyone who filled in a form. */
final class Url
{
    /** Null for an address that runs a script when someone presses it, such as "javascript:alert(1)". */
    public static function safe(?string $url): ?string
    {
        // Browsers skip spaces and invisible characters, wherever they are in the first word.
        $start = strtolower((string) preg_replace('/[\x00-\x20\x7f]+/', '', substr((string) $url, 0, 100)));

        return $url === null || $url === '' || preg_match('/^(javascript|vbscript|data):/', $start) === 1 ? null : $url;
    }
}
