<?php

declare(strict_types=1);

namespace Duo\Tables\Concerns;

use Closure;
use Duo\Forms\Form;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Components\Field;
use Duo\Support\ComponentName;
use Duo\Tables\Columns\Column;
use Duo\Tables\Columns\TextColumn;
use Duo\Tables\Contracts\ColumnChoices;
use Duo\Tables\Filters\Filter;
use Duo\Tables\Filters\TrashedFilter;
use Duo\Tables\Group;
use Duo\Tables\PageMode;
use Duo\Tables\Sources\Criteria;
use Duo\Tables\State;
use Duo\Tables\TableTab;
use Duo\Tables\Views\TableView;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** The part of a table that turns what someone chose into the records to show. */
trait ReadsState
{
    /** How many "all" are at most. More would make the browser and the server stop answering. */
    private const int ALL = 1000;

    private const int MOST_WORDS = 10;

    private readonly State $state;

    /** @var array<string, Model|null> */
    private array $found = [];

    /** @var array<string, Form> */
    private array $forms = [];

    /** @var Paginator<array-key, Model>|CursorPaginator<array-key, Model>|Collection<int, Model>|null */
    private Paginator|CursorPaginator|Collection|null $pages = null;

    /** @var TableView<Model>|null */
    private ?TableView $drawnView = null;

    /** @var array<string, mixed>|null */
    private ?array $filterValues = null;

    /** @var array<array-key, mixed> */
    private array $firstFilters = [];

    /** @internal */
    public function getState(): State
    {
        return $this->state;
    }

    /**
     * What it starts with: from the address, or from last time, or else as you defined it.
     *
     * @internal
     *
     * @param  array<string, mixed>  $given
     */
    public function start(array $given): void
    {
        $this->state->start([
            'group' => $this->defaultGroup ?? '',
            'tab' => $this->getFirstTab(),
            'perPage' => $this->perPage,
            'ready' => ! $this->isDeferred,
            ...$this->startColumns(),
            ...array_diff_key($given, ['filters' => true]),
        ]);

        if ($this->getFilters() === []) {
            return;
        }

        $form = $this->getActiveForm();
        $form->fill();
        $this->firstFilters = (array) $this->state->get('filters');

        if (is_array($given['filters'] ?? null)) {
            $defaults = $this->state->get('filters');
            $form->fill(array_replace_recursive($defaults, array_intersect_key($given['filters'], $defaults)));

            // Someone may have typed anything in the address.
            foreach ($form->getFieldValues() as $path => $value) {
                $form->getFieldAt($path)?->accepts($value) || $form->setRawValue($path, null);
            }
        }

        $this->state->set('drafts', $this->filtersOnButton ? $this->state->get('filters') : []);
    }

    /**
     * What something is before anyone changes it, which is left out of the address.
     *
     * @internal
     */
    public function getFirstValue(string $name): mixed
    {
        return match ($name) {
            'filters' => $this->firstFilters,
            'finds' => [],
            'page' => 1,
            'perPage' => $this->perPage,
            'group' => $this->defaultGroup ?? '',
            'tab' => $this->getFirstTab(),
            default => '',
        };
    }

    /** Called after something changed what the table shows. */
    public function forgetRecords(): void
    {
        $this->pages = $this->drawnView = $this->filterValues = null;
        $this->found = [];
    }

    // --- Columns

    private function getChoiceKey(): string
    {
        return ComponentName::of($this->livewire).":{$this->name}";
    }

    /** @return array<string, mixed> */
    private function startColumns(): array
    {
        $names = $this->getToggleable();

        if ($names === [] && ! $this->movesColumns) {
            return [];
        }

        $choice = app(ColumnChoices::class)->get($this->getChoiceKey());
        $known = $choice['known'] ?? [];
        $first = array_values(array_filter($this->getColumns(), fn (Column $column): bool => $column->isToggleable() && ! $column->isHiddenAtFirst()));
        $shown = array_map(fn (Column $column): string => $column->getName(), $first);

        return [
            // A column that was added since then starts as you defined it.
            'shown' => array_values(array_filter($names, fn (string $name): bool => in_array($name, in_array($name, $known, true) ? $choice['shown'] ?? [] : $shown, true))),
            'order' => $choice['order'] ?? [],
        ];
    }

    /** @internal */
    public function saveColumns(): void
    {
        app(ColumnChoices::class)->put($this->getChoiceKey(), ['known' => $this->getToggleable(), 'shown' => $this->state->getShown(), 'order' => $this->state->getOrder()]);
    }

    /** @return list<string> */
    private function getToggleable(): array
    {
        return array_values(array_map(fn (Column $column): string => $column->getName(), array_filter($this->getColumns(), fn (Column $column): bool => $column->isToggleable())));
    }

    /** @return list<Column> Those that this user may see, in the order they chose */
    public function getColumnsInOrder(): array
    {
        $columns = $this->getColumns();
        $order = $this->movesColumns ? array_flip($this->state->getOrder()) : [];

        if ($order === []) {
            return $columns;
        }

        $last = -1;
        $places = [];

        // One that they never moved stays behind the one before it.
        foreach ($columns as $column) {
            $places[$column->getName()] = $last = $order[$column->getName()] ?? $last;
        }

        usort($columns, fn (Column $a, Column $b): int => $places[$a->getName()] <=> $places[$b->getName()]);

        return $columns;
    }

    /** @return list<Column> */
    public function getShownColumns(): array
    {
        $shown = $this->state->getShown();

        return array_values(array_filter($this->getColumnsInOrder(), fn (Column $column): bool => ! $column->isToggleable() || in_array($column->getName(), $shown, true)));
    }

    /** @return list<Column> The same, with those inside a stack instead of the stack itself */
    private function getSingleColumns(): array
    {
        return array_merge(...array_map(fn (Column $column): array => $column->getColumns(), $this->getShownColumns()));
    }

    /** @internal */
    public function moveColumn(string $name, int $position): void
    {
        $names = array_map(fn (Column $column): string => $column->getName(), $this->getColumnsInOrder());

        if (! $this->movesColumns || ! in_array($name, $names, true)) {
            return;
        }

        $names = array_values(array_diff($names, [$name]));
        array_splice($names, max(0, min(count($names), $position)), 0, [$name]);
        $this->state->set('order', $names);
        $this->saveColumns();
    }

    // --- Search

    /** @return list<Column> */
    private function getSearched(): array
    {
        return ! $this->searchable ? [] : [
            ...array_values(array_filter($this->getSingleColumns(), fn (Column $column): bool => $column->isSearchable() && ! $column->hasOwnSearch())),
            ...array_map(fn (string $name): Column => TextColumn::make($name)->searchable(), $this->extraSearch),
        ];
    }

    public function isSearchable(): bool
    {
        return $this->getSearched() !== [];
    }

    /** @return list<string> Text between quotes stays together */
    private static function split(string $search): array
    {
        preg_match_all('/"([^"]+)"|[^\s"]+/u', $search, $found, PREG_SET_ORDER);

        return array_slice(array_values(array_unique(array_map(fn (array $match): string => trim($match[1] ?? $match[0]), $found))), 0, self::MOST_WORDS);
    }

    // --- Filters

    private function makeFilterForm(string $place): Form
    {
        if (isset($this->forms[$place])) {
            return $this->forms[$place];
        }

        return $this->forms[$place] = Form::make()
            ->attachTo($this->livewire, "{$this->name}-filters")
            ->statePath($this->state->pathOf($place))
            ->model($this->rows === null ? $this->getModel() : null)
            ->operation('filter')
            ->marksOptional(false)
            ->columns($this->filterColumns)
            ->live(! $this->filtersOnButton)
            ->schema(array_map(fn (Filter $filter): Component => $filter->toComponent(), $this->getFilters()));
    }

    /** The filters as they are now. With filtersOnButton(), what someone fills in is in getFilterForm() until they press it. */
    public function getActiveForm(): Form
    {
        return $this->makeFilterForm('filters');
    }

    /** @return array<string, mixed> What was filled in, by filter */
    public function getFilterValues(): array
    {
        if ($this->filterValues !== null) {
            return $this->filterValues;
        }

        $values = [];
        $form = $this->getFilters() === [] ? null : $this->getActiveForm();
        $own = array_filter($this->getFilters(), fn (Filter $filter): bool => $filter->hasSchema());
        $own = array_map(fn (Filter $filter): string => $filter->getName(), $own);

        foreach (array_keys($form?->getFieldValues() ?? []) as $path) {
            $field = $form?->getFieldAt($path);

            // A field that is hidden may still have an old value.
            if ($field?->isShown()) {
                $name = Str::after($path, 'filters.');
                $value = $field->getState();
                // Text in a field for a number would stop PostgreSQL, so what a field doesn't take counts as empty.
                $isWrong = filled($value) && in_array(Str::before($name, '.'), $own, true) && ! $form->accepts($field);
                data_set($values, $name, $isWrong ? null : $value);
            }
        }

        /** @var array<string, mixed> */
        return $this->filterValues = $values;
    }

    /**
     * @param  array<string, mixed>|null  $values
     * @return list<array{Filter, mixed}>
     */
    public function getActiveFilters(?array $values = null): array
    {
        $values ??= $this->getFilterValues();
        $active = [];

        foreach ($this->getFilters() as $filter) {
            $value = $values[$filter->getName()] ?? null;

            if ($filter->isActive($value)) {
                $active[] = [$filter, $value];
            }
        }

        return $active;
    }

    /**
     * Empties one filter, or all of them and the search too.
     *
     * @internal
     */
    public function clear(?string $name): void
    {
        $filters = (array) $this->state->get('filters');

        foreach ($name === null ? array_keys($filters) : [$name] as $key) {
            if (array_key_exists($key, $filters)) {
                $filters[$key] = self::emptied($filters[$key]);
            }
        }

        $this->state->set('filters', $filters);
        $this->filtersOnButton && $this->state->set('drafts', $filters);

        if ($name === null) {
            $this->state->set('search', '');
            $this->state->set('finds', []);
        }

        $this->state->set('page', 1);
        $this->flushForms();
    }

    private static function emptied(mixed $value): mixed
    {
        return match (true) {
            is_bool($value) => false,
            is_array($value) => array_is_list($value) ? [] : array_map(self::emptied(...), $value),
            // Null would be left out of the address, and then a filter that is on at first would come back.
            default => '',
        };
    }

    /** @internal */
    public function applyDrafts(): void
    {
        $this->state->set('filters', $this->state->get('drafts'));
        $this->state->set('page', 1);
        $this->flushForms();
    }

    private function flushForms(): void
    {
        foreach ($this->forms as $form) {
            $form->flush();
        }

        $this->forgetRecords();
    }

    // --- Everything together

    /** @return array{Column, 'asc'|'desc'}|null */
    public function getSort(): ?array
    {
        [$name, $direction] = $this->state->getSort() ?? [null, 'asc'];
        $column = array_find($this->getSingleColumns(), fn (Column $column): bool => $column->getName() === $name && $column->isSortable());

        return $column === null ? null : [$column, $direction];
    }

    /** @return array{string, 'asc'|'desc'}|null The column that the records are sorted by now, also if nobody chose that */
    public function getSortShown(): ?array
    {
        $sort = $this->getSort();

        return match (true) {
            $sort !== null => [$sort[0]->getName(), $sort[1]],
            $this->defaultSort !== null && is_string($this->defaultSort[0]) => [$this->defaultSort[0], $this->defaultSort[1]],
            default => null,
        };
    }

    /** The column that the records are sorted by if nobody chose one. */
    public function getFirstSort(): ?string
    {
        return is_string($this->defaultSort[0] ?? null) ? $this->defaultSort[0] : null;
    }

    public function getGroup(): ?Group
    {
        $group = $this->state->getGroup();

        return $group === null ? null : $this->findGroup($group[0]);
    }

    private function getFirstTab(): string
    {
        return $this->defaultTab ?? $this->getTabs()[0]->name ?? '';
    }

    /** The one that is open. Null if the table has no tabs. */
    public function getTab(?string $name = null): ?TableTab
    {
        $tabs = $this->getTabs();
        $find = fn (string $name): ?TableTab => array_find($tabs, fn (TableTab $tab): bool => $tab->name === $name);

        return $find($name ?? $this->state->getTab()) ?? $find($this->getFirstTab()) ?? $tabs[0] ?? null;
    }

    /** @return int|'all' */
    public function getPerPage(): int|string
    {
        $chosen = $this->state->getPerPage();

        return in_array($chosen, $this->perPageOptions, true) ? $chosen : $this->perPage;
    }

    /** @return list<int|'all'> */
    public function getPerPageOptions(): array
    {
        if ($this->perPageOptions === []) {
            return [];
        }

        $options = array_unique([...$this->perPageOptions, $this->perPage], SORT_REGULAR);
        usort($options, fn (int|string $a, int|string $b): int => ($a === 'all' ? PHP_INT_MAX : $a) <=> ($b === 'all' ? PHP_INT_MAX : $b));

        return $options;
    }

    public function getPageMode(): PageMode
    {
        return $this->pageMode;
    }

    /**
     * @param  array{search: string, finds: array<string, string>, filters: array<string, mixed>, tab: string}|null  $selection  What a selection of "all" was made with
     */
    public function getCriteria(?array $selection = null): Criteria
    {
        $search = $this->isSearchable() ? $selection['search'] ?? $this->state->getSearch() : '';
        $finds = [];

        foreach ($selection['finds'] ?? $this->state->getFinds() as $name => $text) {
            $column = array_find($this->getSingleColumns(), fn (Column $column): bool => $column->getName() === $name && $column->hasOwnSearch());
            $words = $column === null ? [] : self::split($text);

            if ($column !== null && $words !== []) {
                $finds[] = [$column, $words];
            }
        }

        $isReordering = $this->isReorderable() && $this->state->isReordering();
        $perPage = $this->getPerPage();
        $group = $this->state->getGroup();
        $sort = $isReordering ? null : $this->getSort();

        return new Criteria(
            search: $search,
            words: self::split($search),
            searched: $this->getSearched(),
            finds: $finds,
            filters: $this->getActiveFilters($selection['filters'] ?? null),
            sort: $sort,
            order: $isReordering || ($sort === null && $this->defaultSort === null) ? $this->reorders : null,
            group: $group === null || $isReordering || ($found = $this->findGroup($group[0])) === null ? null : [$found, $group[1]],
            columns: [...$this->getSingleColumns(), ...$this->getDetails()],
            tab: $this->getTab($selection['tab'] ?? null),
            mode: $this->pageMode,
            page: $this->state->getPage(),
            cursor: $this->state->getCursor(),
            // More of them at once, because a record can only be moved among those on the page.
            perPage: $this->pageMode === PageMode::None ? null : ($perPage === 'all' ? self::ALL : max($isReordering ? 200 : 1, $perPage)),
        );
    }

    /** @return Paginator<array-key, Model>|CursorPaginator<array-key, Model>|Collection<int, Model> */
    public function getPages(): Paginator|CursorPaginator|Collection
    {
        return $this->pages ??= $this->getSource()->getRecords($this->getCriteria());
    }

    /**
     * Whether someone asked for the records in this request.
     *
     * @internal
     */
    public function hasRecords(): bool
    {
        return $this->pages !== null;
    }

    /** @return list<Model> */
    public function getRecordsOnPage(): array
    {
        $pages = $this->getPages();

        return array_values($pages instanceof Collection ? $pages->all() : $pages->items());
    }

    /** @return string|null What the filter for deleted records is set to: "with", "only", or "" for without. Null if there is no such filter */
    public function getDeletedShown(): ?string
    {
        $filter = array_find($this->getFilters(), fn (Filter $filter): bool => $filter instanceof TrashedFilter);
        $value = $filter === null ? null : $this->getFilterValues()[$filter->getName()] ?? '';

        return is_string($value) ? $value : null;
    }

    // --- Selected records

    /**
     * What is selected now, in a form that can wait until someone answers a dialog.
     *
     * @internal
     *
     * @return array{all: bool, keys: list<string>, search: string, finds: array<string, string>, filters: array<string, mixed>, tab: string, count: int}
     */
    public function getSelection(): array
    {
        $selected = $this->state->getSelected();
        $selection = [
            ...$selected,
            'search' => $selected['all'] ? $this->state->getSearch() : '',
            'finds' => $selected['all'] ? $this->state->getFinds() : [],
            // Also a date or an enum, as the browser and the database write them.
            'filters' => $selected['all'] ? (array) json_decode((string) json_encode($this->getFilterValues()), true) : [],
            'tab' => $selected['all'] ? $this->getTab()->name ?? '' : '',
            'count' => count($selected['keys']),
        ];

        if ($selected['all']) {
            $selection['count'] = 0;

            if ($this->isSelective()) {
                $this->eachSelected($selection, 500, function (Collection $records) use (&$selection): void {
                    $selection['count'] += $records->count();
                });
            } else {
                $selection['count'] = max(0, $this->getSource()->count($this->getCriteria($selection)) - count($selected['keys']));
            }
        }

        return $selection;
    }

    /**
     * Goes through the selected records, without those that can't be selected.
     *
     * @internal
     *
     * @param  array{all: bool, keys: list<string>, search: string, finds: array<string, string>, filters: array<string, mixed>, tab: string, count: int}  $selection
     * @param  Closure(Collection<int, Model>): mixed  $each
     */
    public function eachSelected(array $selection, int $size, Closure $each): void
    {
        $which = $selection['all'] ? $this->getCriteria($selection) : $selection['keys'];

        $this->getSource()->chunk($which, $size, function (Collection $records) use ($selection, $each): mixed {
            $records = $records->filter(fn (Model $record): bool => $this->isSelectable($record) && ! ($selection['all'] && in_array((string) $record->getKey(), $selection['keys'], true)))->values();

            return $records->isEmpty() ? null : $each($records);
        });
    }
}
