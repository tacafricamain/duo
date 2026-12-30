<?php

declare(strict_types=1);

namespace Duo\Tables\Sources;

use Duo\Tables\Columns\Column;
use Duo\Tables\Filters\Filter;
use Duo\Tables\Group;
use Duo\Tables\PageMode;
use Duo\Tables\TableTab;

/** Which records someone wants to see, and in which order. Everything in it was checked. */
final readonly class Criteria
{
    /**
     * @param  list<string>  $words  A record has to have all of them, in any of the searched columns
     * @param  list<Column>  $searched
     * @param  list<array{Column, list<string>}>  $finds  The same for one column
     * @param  list<array{Filter, mixed}>  $filters  Those that are active, with what was filled in
     * @param  array{Column, 'asc'|'desc'}|null  $sort
     * @param  string|null  $order  A column with a number, if the records are in an order that people gave them
     * @param  array{Group, 'asc'|'desc'}|null  $group
     * @param  list<Column>  $columns  Those that are shown
     * @param  TableTab|null  $tab  The one that is open
     * @param  int<1, max>  $page
     * @param  positive-int|null  $perPage  Null for all of them
     */
    public function __construct(
        public string $search = '',
        public array $words = [],
        public array $searched = [],
        public array $finds = [],
        public array $filters = [],
        public ?array $sort = null,
        public ?string $order = null,
        public ?array $group = null,
        public array $columns = [],
        public ?TableTab $tab = null,
        public PageMode $mode = PageMode::None,
        public int $page = 1,
        public ?string $cursor = null,
        public ?int $perPage = null,
    ) {}

    /** Whether a search or a filter may be hiding records. A tab isn't one of those: people see which one is open. */
    public function isNarrowed(): bool
    {
        return $this->words !== [] || $this->finds !== [] || $this->filters !== [];
    }
}
