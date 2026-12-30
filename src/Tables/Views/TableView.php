<?php

declare(strict_types=1);

namespace Duo\Tables\Views;

use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Actions\Views\ActionList;
use Duo\Actions\Views\GroupView;
use Duo\Actions\Views\Stencil;
use Duo\Forms\Form;
use Duo\Schemas\Defaults;
use Duo\Support\Format;
use Duo\Support\Icon;
use Duo\Tables\Columns\Column;
use Duo\Tables\Columns\EditableColumn;
use Duo\Tables\Sources\Criteria;
use Duo\Tables\State;
use Duo\Tables\Summary;
use Duo\Tables\Table;
use Duo\Tables\TableTab;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use LogicException;

/**
 * Everything that a screen may know about a table. Duo's own view draws from it, and so can yours:
 *
 *     foreach ($table->rows() as $row) {{ $row->cell('name') }}
 *
 * Nothing is looked up before it is asked for, and then only once.
 *
 * @template-covariant TModel of Model
 */
final class TableView
{
    /** From this many on, the actions of a row are in a menu. */
    private const int MANY = 3;

    /** @var array<string, mixed> */
    private array $known = [];

    private readonly Stencil $stencil;

    public readonly string $name;

    /** For id="" in HTML. */
    public readonly string $id;

    /** @internal */
    public function __construct(private readonly Table $table, private readonly State $state)
    {
        $this->name = $table->getName();
        $this->id = 'duo-'.substr($table->getLivewire()->getId(), 0, 6).$this->name;
        $this->stencil = new Stencil;
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $make
     * @return T
     */
    private function once(string $name, \Closure $make): mixed
    {
        if (! array_key_exists($name, $this->known)) {
            $this->known[$name] = $make();
        }

        return $this->known[$name];
    }

    // --- Words

    public function heading(): ?string
    {
        return $this->table->getHeading();
    }

    public function description(): ?string
    {
        return $this->table->getDescription();
    }

    /** What the records are called: "clients". */
    public function label(): string
    {
        return $this->table->getLabels()[1];
    }

    /** What one of them is called: "client". */
    public function labelOfOne(): string
    {
        return $this->table->getLabels()[0];
    }

    // --- Columns

    /** @return list<ColumnView> */
    public function columns(): array
    {
        return $this->once('columns', function (): array {
            $columns = $this->table->getShownColumns();
            $sort = $this->table->getSortShown();
            $roles = $this->getRoles($columns);
            $isReordering = $this->isReordering();

            return array_map(function (Column $column) use ($sort, $roles, $isReordering): ColumnView {
                $name = $column->getName();
                $sorted = ! $isReordering && $sort !== null && $sort[0] === $name ? $sort[1] : null;
                $sortable = array_find($column->getColumns(), fn (Column $one): bool => $one->isSortable());
                $role = $roles[$name] ?? null;

                return new ColumnView(
                    name: $name,
                    label: $column->getLabel(),
                    align: $column->getAlign(),
                    width: $column->getWidth(),
                    tooltip: $column->getHeaderTooltip(),
                    group: $column->getGroup(),
                    role: $role,
                    sorted: $sorted,
                    sortClick: $sortable === null || $isReordering ? null : $this->change('sort', $this->getNextSort($name, $sorted)),
                    searchPath: $column->hasOwnSearch() ? $this->state->pathOf("finds.{$name}") : null,
                    class: implode(' ', array_filter([
                        $role === null ? 'is-wide-only' : "is-{$role}",
                        $column->getAlign() === 'start' ? null : "is-{$column->getAlign()}",
                        $column->isWrapping() ? 'is-wrapping' : null,
                    ])),
                );
            }, $columns);
        });
    }

    /**
     * From low to high, then from high to low, and then as the table was at first.
     *
     * @param  'asc'|'desc'|null  $sorted
     */
    private function getNextSort(string $name, ?string $sorted): string
    {
        return match ($sorted) {
            'asc' => "-{$name}",
            'desc' => $this->table->getSort() !== null && $this->table->getFirstSort() !== $name ? '' : $name,
            default => $name,
        };
    }

    /**
     * What each column is in the list on a phone. Those that nobody gave a role get one if there is a place left.
     *
     * @param  list<Column>  $columns
     * @return array<string, 'primary'|'secondary'|'status'|'extra'>
     */
    private function getRoles(array $columns): array
    {
        $main = $this->table->getMainColumn();
        $roles = [];

        foreach ($columns as $column) {
            $role = $column === $main ? 'primary' : $column->getRole();
            $role === null || $roles[$column->getName()] = $role;
        }

        foreach ($columns as $column) {
            // Something to fill in needs its label, which this place doesn't have.
            if ($column->isText() && ! $column instanceof EditableColumn && ! isset($roles[$column->getName()]) && ! in_array('secondary', $roles, true)) {
                $roles[$column->getName()] = 'secondary';
            }
        }

        return $roles;
    }

    /** For a cell of a column that isn't shown: that is fine, unless there is no such column at all. */
    public function checkColumn(string $name): void
    {
        $names = array_map(fn (Column $column): string => $column->getName(), $this->table->getAllColumns());

        if (! in_array($name, $names, true)) {
            throw new LogicException("Duo: the table {$this->name}() has no column \"{$name}\". It has: ".implode(', ', $names).'.');
        }
    }

    /** @return bool Whether some columns have a heading above them */
    public function hasColumnGroups(): bool
    {
        return array_filter($this->columns(), fn (ColumnView $column): bool => $column->group !== null) !== [];
    }

    /** @return list<array{label: string|null, span: int}> */
    public function columnGroups(): array
    {
        $groups = [];

        foreach ($this->columns() as $column) {
            $last = array_key_last($groups);

            if ($last !== null && $groups[$last]['label'] === $column->group) {
                $groups[$last]['span']++;
            } else {
                $groups[] = ['label' => $column->group, 'span' => 1];
            }
        }

        return $groups;
    }

    /** How many cells a row has, with those for the selection, the photo and the buttons. */
    public function width(): int
    {
        return count($this->columns()) + (int) $this->hasStart() + (int) $this->hasActions();
    }

    /** Whether rows start with a cell for a checkbox, a photo, a handle or an arrow. */
    public function hasStart(): bool
    {
        return $this->once('hasStart', fn (): bool => $this->isSelectable() || $this->hasAvatars() || $this->isReordering() || $this->hasDetails());
    }

    // --- Rows

    /** Whether the records are there. A table that is deferred() gets them after the page itself. */
    public function isReady(): bool
    {
        return $this->state->isReady();
    }

    /** @return list<RowView<TModel>> */
    public function rows(): array
    {
        /** @var list<RowView<TModel>> */
        return $this->once('rows', function (): array {
            $columns = [];

            foreach ($this->table->getShownColumns() as $column) {
                $columns[$column->getName()] = $column;
            }

            return array_map(fn (Model $record): RowView => new RowView($this->table, $this, $record, $columns, (string) $record->getKey()), $this->isReady() ? $this->table->getRecordsOnPage() : []);
        });
    }

    /** @return list<SectionView<TModel>> The rows, by group. Without groups there is one section */
    public function sections(): array
    {
        /** @var list<SectionView<TModel>> */
        return $this->once('sections', function (): array {
            $group = $this->isReordering() ? null : $this->table->getGroup();

            if ($group === null || $this->rows() === []) {
                return [new SectionView('', null, null, false, false, $this->rows(), [])];
            }

            $records = $this->table->getRecordsOnPage();
            $found = [];

            foreach ($this->rows() as $index => $row) {
                $key = $group->getKey($records[$index]);
                $found[$key]['record'] ??= $records[$index];
                $found[$key]['rows'][] = $row;
            }

            $firsts = array_column($found, 'record');
            $summaries = $this->summarize($firsts);

            return array_map(fn (array $one, string|int $key): SectionView => new SectionView(
                (string) $key,
                $group->getTitle($one['record']),
                $group->getDescription($one['record']),
                $group->isCollapsible(),
                $group->startsCollapsed(),
                $one['rows'],
                $summaries[(string) $key] ?? [],
            ), $found, array_keys($found));
        });
    }

    /** @return array<string, list<array{label: string, text: string}>> What the columns add up to, over all pages */
    public function summaries(): array
    {
        return $this->once('summaries', fn (): array => $this->rows() === [] || $this->isReordering() ? [] : $this->summarize(null)[''] ?? []);
    }

    /**
     * @param  list<Model>|null  $groups
     * @return array<string, array<string, list<array{label: string, text: string}>>>
     */
    private function summarize(?array $groups): array
    {
        $columns = array_values(array_filter($this->table->getShownColumns(), fn (Column $column): bool => $column->getSummaries() !== []));

        if ($columns === []) {
            return [];
        }

        $found = [];

        foreach ($this->table->getSource()->summarize($this->table->getCriteria(), $columns, $groups === null ? null : $this->table->getGroup(), $groups) as $key => $results) {
            foreach ($columns as $column) {
                $found[(string) $key][$column->getName()] = array_map(fn (Summary $summary, int $number): array => [
                    'label' => $summary->getLabel(),
                    'text' => $summary->write($column, $results[$column->getName()][$number] ?? []),
                ], $column->getSummaries(), array_keys($column->getSummaries()));
            }
        }

        return $found;
    }

    /**
     * The HTML around the text of the main cell, which makes the whole row a link or a button.
     *
     * @internal
     *
     * @return array{string|null, string}
     */
    public function getRowLink(Model $record): array
    {
        if ($this->isReordering()) {
            return [null, ''];
        }

        $url = $this->table->getRowUrl($record);

        if ($url !== null) {
            return ['<a class="duo-row-link" href="'.e($url).'"'.($this->navigates() && ! str_starts_with($url, 'http') ? ' wire:navigate' : '').'>', '</a>'];
        }

        $name = $this->table->getRowAction();
        $view = $name === null ? null : ($this->table->findAction('row', $name) ?? throw new LogicException("Duo: the table {$this->name}() has ->rowAction('{$name}'), and there is no such action in its rowActions()."))->for($record)->toView();

        if ($view === null || $view->isDisabled) {
            return [null, ''];
        }

        return $view->url !== null
            ? ['<a class="duo-row-link" href="'.e($view->url).'">', '</a>']
            : ["<button type=\"button\" class=\"duo-row-link\" {$view->attributes->except(['wire:key', 'data-duo-keys', 'aria-keyshortcuts'])->toHtml()}>", '</button>'];
    }

    private function navigates(): bool
    {
        return app(Defaults::class)->navigates;
    }

    public function hasAvatars(): bool
    {
        return $this->getAvatarColumn() !== null;
    }

    private function getAvatarColumn(): ?Column
    {
        return $this->once('avatar', fn (): ?Column => array_find($this->table->getShownColumns(), fn (Column $column): bool => $column->hasAvatar()));
    }

    /** @internal */
    public function drawAvatar(Model $record): ?string
    {
        $column = $this->getAvatarColumn();

        if ($column === null) {
            return null;
        }

        $url = $column->getAvatar($record);

        if ($url !== null) {
            return '<img src="'.e($url).'" alt="" loading="lazy" class="duo-avatar">';
        }

        $words = array_slice(array_values(array_filter(explode(' ', $column->getPlainText($record)))), 0, 2);

        return '<span class="duo-avatar" aria-hidden="true" data-initials="'.e(mb_strtoupper(implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), $words)))).'"></span>';
    }

    public function hasDetails(): bool
    {
        return $this->once('hasDetails', fn (): bool => $this->table->getDetails() !== []);
    }

    /** @internal */
    public function drawDetails(Model $record): string
    {
        $html = '';

        foreach ($this->table->getDetails() as $column) {
            $html .= '<div><dt>'.e($column->getLabel()).'</dt><dd>'.$column->toCell($record).'</dd></div>';
        }

        return "<dl class=\"duo-details\">{$html}</dl>";
    }

    // --- Actions

    /** @return ActionList Those above the table */
    public function actions(): ActionList
    {
        return $this->once('actions', fn (): ActionList => new ActionList($this->table->getActions('top')));
    }

    /** @return ActionList For what is selected */
    public function bulkActions(): ActionList
    {
        return $this->once('bulk', fn (): ActionList => new ActionList($this->table->getActions('bulk')));
    }

    /** Whether rows end with a cell for buttons. */
    public function hasActions(): bool
    {
        return $this->once('hasActions', fn (): bool => ! $this->isReordering() && $this->table->getActions('row') !== []);
    }

    /** @internal */
    public function drawRowActions(Model $record): string
    {
        $views = [];

        /** @var list<Action|ActionGroup> $actions */
        $actions = $this->once('rowActions', fn (): array => $this->table->getActions('row'));

        foreach ($actions as $action) {
            $view = $action->for($record)->toView();
            $view === null || $views[] = $view;
        }

        if ($views !== [] && count($actions) >= self::MANY && ! $this->table->hasInlineActions()) {
            $views = [new GroupView(__('duo::tables.actions', ['record' => $this->table->getRecordTitle($record)]), null, null, false, $views)];
        }

        return implode('', array_map($this->stencil->draw(...), $views));
    }

    /** Whether people can select records: there is something to do with them. */
    public function isSelectable(): bool
    {
        return ! $this->isReordering() && $this->table->isSelectable() && ! $this->bulkActions()->isEmpty();
    }

    /** Changes with the search and the filters. Then the browser forgets what was selected, because it may not be there any more. */
    public function matches(): string
    {
        return hash('crc32b', (string) json_encode([$this->state->getSearch(), $this->state->getFinds(), $this->table->getFilterValues(), $this->table->getTab()?->name]));
    }

    public function selectionLimit(): ?int
    {
        return $this->table->getSelectionLimit();
    }

    // --- Search and filters

    public function isSearchable(): bool
    {
        return $this->table->isSearchable();
    }

    public function placeholder(): string
    {
        return $this->table->getSearchPlaceholder() ?? __('duo::tables.search', ['label' => $this->label()]);
    }

    /** wire:model for one of the things people can choose: search, perPage, group or sort. */
    public function path(string $name): string
    {
        return $this->state->pathOf($name);
    }

    /** What is chosen now. */
    public function value(string $name): mixed
    {
        return $this->state->get($name);
    }

    /** wire:click for a button that chooses something: $table->change('page', 2). */
    public function change(string $name, string|int $value): string
    {
        return "\$set('{$this->state->pathOf($name)}', ".(is_int($value) ? $value : "'".addslashes($value)."'").')';
    }

    public function hasFilters(): bool
    {
        return $this->table->getFilters() !== [];
    }

    /** The fields of the filters. */
    public function filters(): Form
    {
        return $this->table->getFilterForm();
    }

    /** @return 'sheet'|'menu'|'above' */
    public function filtersIn(): string
    {
        return $this->table->getFiltersIn();
    }

    public function isFilteringOnButton(): bool
    {
        return $this->table->isFilteringOnButton();
    }

    /** @return array<string, string> What the filters are set to now, by the name of the filter */
    public function chips(): array
    {
        return $this->once('chips', function (): array {
            $chips = [];

            foreach ($this->table->getActiveFilters() as [$filter, $state]) {
                $text = $filter->getIndicator($state);
                $text === null || $chips[$filter->getName()] = $text;
            }

            return $chips;
        });
    }

    /** Whether a search or a filter may be hiding records. */
    public function isNarrowed(): bool
    {
        return $this->once('narrowed', fn (): bool => $this->table->getCriteria()->isNarrowed());
    }

    /** @return list<TabView> The tabs above the table */
    public function tabs(): array
    {
        return $this->once('tabs', function (): array {
            $open = $this->table->getTab();

            return array_map(function (TableTab $tab) use ($open): TabView {
                $badge = $tab->isCounting() ? Format::number($this->table->getSource()->count(new Criteria(tab: $tab))) : $tab->getBadge();

                return new TabView($tab->name, $tab->getLabel(), $tab->getIcon(), $badge === null ? null : (string) $badge, $tab->getBadgeTone(), $tab === $open, $this->change('tab', $tab->name));
            }, $this->table->getTabs());
        });
    }

    // --- Pages, groups and columns

    /** @return Paginator<array-key, Model>|CursorPaginator<array-key, Model>|null Null if everything is on one page */
    public function pages(): Paginator|CursorPaginator|null
    {
        $pages = $this->isReady() ? $this->table->getPages() : null;

        return $pages instanceof Collection ? null : $pages;
    }

    /** How many records match, if somebody counted them. */
    public function total(): ?int
    {
        $pages = $this->isReady() ? $this->table->getPages() : null;

        return match (true) {
            $pages instanceof Collection => $pages->count(),
            $pages instanceof LengthAwarePaginator => $pages->total(),
            default => null,
        };
    }

    /**
     * The buttons for pages: numbers, and null for what is left out.
     *
     * @return list<int|null>
     */
    public function pageNumbers(): array
    {
        $pages = $this->pages();

        if (! $pages instanceof LengthAwarePaginator || $pages->lastPage() < 2) {
            return [];
        }

        $last = $pages->lastPage();
        $now = $pages->currentPage();
        $shown = array_values(array_unique(array_filter([1, $now - 1, $now, $now + 1, $last, ...($now < 4 ? [2, 3, 4] : []), ...($now > $last - 3 ? [$last - 3, $last - 2, $last - 1] : [])], fn (int $page): bool => $page >= 1 && $page <= $last)));
        sort($shown);
        $numbers = [];

        foreach ($shown as $index => $page) {
            $gap = $index === 0 ? 0 : $page - $shown[$index - 1];
            // A gap of one page may as well be that page.
            $gap === 2 && $numbers[] = $page - 1;
            $gap > 2 && $numbers[] = null;
            $numbers[] = $page;
        }

        return $numbers;
    }

    /** wire:click for the page before this one. Null if this is the first. */
    public function previous(): ?string
    {
        $pages = $this->pages();

        return match (true) {
            $pages instanceof CursorPaginator => $pages->previousCursor() === null ? null : $this->change('page', $pages->previousCursor()->encode()),
            $pages instanceof Paginator && $pages->currentPage() > 1 => $this->change('page', $pages->currentPage() - 1),
            default => null,
        };
    }

    /** wire:click for the page after this one. Null if this is the last. */
    public function next(): ?string
    {
        $pages = $this->pages();

        return match (true) {
            $pages instanceof CursorPaginator => $pages->nextCursor() === null ? null : $this->change('page', $pages->nextCursor()->encode()),
            $pages instanceof Paginator && $pages->hasMorePages() => $this->change('page', $pages->currentPage() + 1),
            default => null,
        };
    }

    /** @return array<int|string, string> How many records can be on a page */
    public function perPageOptions(): array
    {
        $options = $this->table->getPerPageOptions();

        return array_combine($options, array_map(fn (int|string $option): string => $option === 'all' ? __('duo::tables.all') : (string) $option, $options));
    }

    /** @return array<string, string> What people can group by */
    public function groups(): array
    {
        $groups = [];

        foreach ($this->table->getGroups() as $group) {
            $groups[$group->name] = $group->getLabel();
        }

        return $groups;
    }

    /** @return array<string, array{label: string, canHide: bool}> Every column, for the menu where people choose */
    public function columnChoices(): array
    {
        $choices = [];

        foreach ($this->table->getColumnsInOrder() as $column) {
            if ($column->isToggleable() || $this->table->isMovingColumns()) {
                $choices[$column->getName()] = ['label' => $column->getLabel(), 'canHide' => $column->isToggleable()];
            }
        }

        return $choices;
    }

    public function canMoveColumns(): bool
    {
        return $this->table->isMovingColumns();
    }

    // --- How it behaves

    public function isReorderable(): bool
    {
        return $this->once('reorderable', $this->table->isReorderable(...));
    }

    /** Whether people are moving records now. Then there is nothing else to press. */
    public function isReordering(): bool
    {
        return $this->state->isReordering() && $this->isReorderable();
    }

    public function polling(): ?string
    {
        return $this->table->getPolling();
    }

    public function isStriped(): bool
    {
        return $this->table->isStriped();
    }

    public function isCompact(): bool
    {
        return $this->table->isCompact();
    }

    public function isCards(): bool
    {
        return $this->table->isCards();
    }

    /** @return array{title: string, text: string|null, picture: string, actions: ActionList} What to show without records */
    public function emptyState(): array
    {
        if ($this->isNarrowed()) {
            return ['title' => __('duo::tables.nothing_found'), 'text' => __('duo::tables.nothing_found_text'), 'picture' => 'search', 'actions' => new ActionList([])];
        }

        $empty = $this->table->getEmptyState();
        $tab = $this->table->getTab();
        $title = $tab === null || $tab === ($this->table->getTabs()[0] ?? null) ? $empty['title'] ?? __('duo::tables.nothing_yet', ['label' => $this->label()]) : __('duo::tables.nothing_in_tab', ['label' => $this->label(), 'tab' => $tab->getLabel()]);

        return [...$empty, 'title' => $title, 'actions' => new ActionList($this->table->getActions('empty'))];
    }

    // --- Duo's own parts, for a view of your own

    /**
     * One row of Duo's own table. This isn't a Blade view, because there are many of them and they are all alike: it takes
     * half the time, and the browser gets no marks from Livewire around everything that can be there or not.
     *
     * @internal
     *
     * @param  RowView<Model>  $row
     */
    public function drawRow(RowView $row): string
    {
        $key = e($row->key);
        $tone = $row->tone();
        $isMoving = $this->isReordering();
        $hasDetails = $this->hasDetails() && ! $isMoving;
        $hasMore = ! $hasDetails && ! $isMoving && $this->hidesOnPhones();
        $html = "<tr wire:key=\"row-{$key}\" data-duo-key=\"{$key}\"".($tone === null ? '' : " class=\"duo-tone-{$tone} has-tone\"").($isMoving ? " wire:sort:item=\"{$key}\" data-duo-moves=\"{$key}\"" : '').'>';

        if ($this->hasStart()) {
            $title = e($row->title());
            $icon = fn (string $name): string => $this->once("icon-{$name}", fn (): string => (string) Icon::svg($name));
            $text = fn (string $name, string $with): string => str_replace('{it}', $title, $this->once("text-{$name}", fn (): string => e(__("duo::tables.{$name}", [$with => '{it}']))));
            $avatar = $row->avatar()?->toHtml() ?? '';
            $html .= '<td class="duo-cell-start">';

            if ($isMoving) {
                $html .= "<button type=\"button\" class=\"duo-icon-button is-sm duo-handle\" wire:sort:handle data-duo-move=\"moveDuoRecord\" aria-label=\"{$text('move', 'name')}\">{$icon('drag_indicator')}</button>";
            }

            if ($hasDetails) {
                $html .= $this->drawMore($row);
            }

            $html .= $this->isSelectable()
                ? '<label class="duo-pick'.($avatar === '' ? '' : ' has-avatar')."\"><input type=\"checkbox\" class=\"duo-checkbox\" data-duo-pick value=\"{$key}\" aria-label=\"{$text('select', 'record')}\"".($row->isSelectable() ? '' : ' disabled').">{$avatar}</label>"
                : $avatar;
            $html .= '</td>';
        }

        $main = $this->once('main', fn (): string => array_find($this->columns(), fn (ColumnView $column): bool => $column->role === 'primary')->class ?? '');

        foreach ($this->cells() as $name => $start) {
            $html .= $start === null ? "<th scope=\"row\" class=\"{$main}\">{$row->draw($name, true)}</th>" : "{$start}{$row->draw($name)}</td>";
        }

        if ($hasMore) {
            $html .= '<td class="duo-cell-more">'.$this->drawMore($row).'</td>';
        }

        $html .= ($this->hasActions() ? "<td class=\"duo-cell-end\"><div>{$row->actions()->toHtml()}</div></td>" : '').'</tr>';

        return $hasDetails
            ? "{$html}<tr class=\"duo-row-details\" wire:key=\"details-{$key}\" data-duo-details-of=\"{$key}\" hidden><td colspan=\"{$this->width()}\">{$row->details()->toHtml()}</td></tr>"
            : $html;
    }

    /**
     * An arrow that opens what there is more to see: the details, and on a phone also the columns that have no place there.
     *
     * @param  RowView<Model>  $row
     */
    private function drawMore(RowView $row): string
    {
        [$start, $end] = $this->once('more', fn (): array => explode('{it}', '<button type="button" class="duo-icon-button is-sm duo-more" data-duo-details aria-expanded="false" aria-label="'
            .e(__('duo::tables.details', ['record' => '{it}'])).'">'.Icon::svg('keyboard_arrow_down').'</button>'));

        return $start.e($row->title()).$end;
    }

    private function hidesOnPhones(): bool
    {
        return $this->once('hidesOnPhones', fn (): bool => array_any($this->columns(), fn (ColumnView $column): bool => $column->role === null));
    }

    /** @return array<string, string|null> How the cell of each column starts, by its name. Null for the main one */
    private function cells(): array
    {
        return $this->once('cells', fn (): array => array_combine(
            array_map(fn (ColumnView $column): string => $column->name, $this->columns()),
            array_map(fn (ColumnView $column): ?string => $column->role === 'primary' ? null
                : "<td class=\"{$column->class}\"".(in_array($column->role, [null, 'extra'], true) ? ' data-label="'.e($column->label).'"' : '').'>', $this->columns()),
        ));
    }

    /** The page numbers, how many there are, and how many to show, as Duo draws them. */
    public function pagination(): HtmlString
    {
        return new HtmlString($this->rows() === [] ? '' : $this->shareIcons($this->part('pages')));
    }

    /** Only the records and the pages: what changes when someone searches. A view of your own can print this between its own HTML. */
    public function body(): string
    {
        return $this->shareIcons($this->part('body'));
    }

    /** The same icon is in every row, and it is most of what a row weighs. So each is there once, and the rows point at it. */
    private function shareIcons(string $html): string
    {
        preg_match_all('# viewBox="0 -960 960 960" fill="currentColor" aria-hidden="true"><path d="[^"]{80,}"/>#', $html, $found);
        $shared = array_keys(array_filter(array_count_values($found[0]), fn (int $count): bool => $count > 3));

        if ($shared === []) {
            return $html;
        }

        $uses = $defined = [];

        foreach ($shared as $path) {
            $id = "{$this->id}-".hash('crc32b', $path);
            $uses[$path] = " aria-hidden=\"true\"><use href=\"#{$id}\"/>";
            $defined[] = "<symbol id=\"{$id}\" viewBox=\"0 -960 960 960\" fill=\"currentColor\">".strstr($path, '<path').'</symbol>';
        }

        $end = (int) strpos($html, '>') + 1;

        return substr($html, 0, $end).'<svg class="duo-shared-icons" aria-hidden="true">'.implode('', $defined).'</svg>'.strtr(substr($html, $end), $uses);
    }

    /** @internal */
    public function getRowUrl(Model $record): ?string
    {
        return $this->table->getRowUrl($record);
    }

    /** @internal */
    public function part(string $name): string
    {
        /** @var view-string $view */
        $view = "duo::tables.{$name}";

        return trim(view($view, ['table' => $this])->render());
    }
}
