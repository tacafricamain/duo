<?php

declare(strict_types=1);

namespace Duo\Prototypes\Tables;

/** What the user has asked for. Everything in here comes from the browser and is not trusted. */
final readonly class TableState
{
    /** @param array<array-key, mixed> $filters */
    public function __construct(
        public string $search = '',
        public string $sort = '',
        public string $direction = 'asc',
        public array $filters = [],
        public int $page = 1,
    ) {}
}
