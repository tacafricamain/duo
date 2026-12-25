<?php

declare(strict_types=1);

namespace Duo\Schemas\Contracts;

/** A field that looks for its options on the server while someone types. */
interface FindsOptions
{
    /** @return list<array{string, string}> Values with their labels */
    public function findOptions(string $search): array;
}
