<?php

declare(strict_types=1);

namespace Duo\Tables\Views;

use Illuminate\Database\Eloquent\Model;

/**
 * Records that belong together. Without groups, a table has one of these, without a title.
 *
 * @template-covariant TModel of Model
 */
final readonly class SectionView
{
    /**
     * @param  string|null  $title  Null if the table has no groups
     * @param  list<RowView<TModel>>  $rows
     * @param  array<string, list<array{label: string, text: string}>>  $summaries  By column
     */
    public function __construct(
        public string $key,
        public ?string $title,
        public ?string $description,
        public bool $isCollapsible,
        public bool $startsCollapsed,
        public array $rows,
        public array $summaries,
    ) {}
}
