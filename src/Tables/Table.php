<?php

declare(strict_types=1);

namespace Duo\Tables;

use Closure;
use Duo\Actions\Action;
use Duo\Actions\ActionGroup;
use Duo\Actions\Finder;
use Duo\Actions\Place;
use Duo\Forms\Form;
use Duo\Support\Evaluator;
use Duo\Support\Url;
use Duo\Tables\Columns\Column;
use Duo\Tables\Columns\ColumnGroup;
use Duo\Tables\Columns\EditableColumn;
use Duo\Tables\Concerns\ReadsState;
use Duo\Tables\Filters\Filter;
use Duo\Tables\Filters\TrashedFilter;
use Duo\Tables\Sources\ArraySource;
use Duo\Tables\Sources\EloquentSource;
use Duo\Tables\Sources\Source;
use Duo\Tables\Views\TableView;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Component;
use LogicException;

/**
 * A list of records that people can search, sort and filter. Describe it in a method of a Livewire component:
 *
 *     protected function table(Table $table): Table
 *     {
 *         return $table->query(Client::class)->columns([TextColumn::make('name')->searchable()->sortable()]);
 *     }
 *
 * and print it with {{ $this->table }}.
 *
 * @template TModel of Model = Model
 */
final class Table implements Htmlable
{
    use ReadsState;

    /** @var class-string<Model>|Builder<Model>|Relation<Model, Model, mixed>|Closure|null */
    private string|Builder|Relation|Closure|null $query = null;

    /** @var list<Closure> */
    private array $queryChanges = [];

    /** @var iterable<array-key, mixed>|Closure|null */
    private iterable|Closure|null $rows = null;

    private string $rowKey = 'id';

    private ?Closure $finds = null;

    private ?Source $source = null;

    /** @var list<Column> */
    private array $columns = [];

    /** @var list<Column> */
    private array $details = [];

    /** @var list<Filter> */
    private array $filters = [];

    /** @var 'sheet'|'menu'|'above' */
    private string $filtersIn = 'sheet';

    private bool $filtersOnButton = false;

    private int $filterColumns = 1;

    private bool $searchable = true;

    /** @var list<string> */
    private array $extraSearch = [];

    private ?string $searchPlaceholder = null;

    /** @var array{string|Closure, 'asc'|'desc'}|null */
    private ?array $defaultSort = null;

    private PageMode $pageMode = PageMode::Numbered;

    private int $perPage = 25;

    /** @var list<int|'all'> */
    private array $perPageOptions = [10, 25, 50, 100];

    /** @var list<Group> */
    private array $groups = [];

    private ?string $defaultGroup = null;

    /** @var list<TableTab> */
    private array $tabs = [];

    private ?string $defaultTab = null;

    /** @var array<'row'|'top'|'bulk'|'empty', list<Action|ActionGroup>> */
    private array $actions = ['row' => [], 'top' => [], 'bulk' => [], 'empty' => []];

    private bool $hasInlineActions = false;

    private ?Closure $rowUrl = null;

    private ?string $rowAction = null;

    private ?Closure $rowTone = null;

    private string|Closure|null $recordTitle = null;

    /** @var array{string|null, string|null} */
    private array $labels = [null, null];

    private ?string $heading = null;

    private ?string $description = null;

    /** @var array{title: string|null, text: string|null, picture: string} */
    private array $empty = ['title' => null, 'text' => null, 'picture' => 'nothing'];

    private bool|Closure $selectable = true;

    private ?int $selectsAtMost = null;

    private ?string $reorders = null;

    private ?Closure $reordersWith = null;

    private bool|string|Closure|null $reorderAbility = null;

    private ?string $polls = null;

    private bool $isDeferred = false;

    private bool $isStriped = false;

    private bool $isCompact = false;

    private bool|Closure $isReadOnly = false;

    private bool $isCards = false;

    private bool $movesColumns = false;

    private string|bool $url = true;

    private bool $inSession = false;

    private ?string $view = null;

    private bool $exposesRecords = false;

    private bool $asksPolicy = true;

    /** @var array<string, bool> */
    private array $allowed = [];

    /** @internal */
    public function __construct(private readonly Component $livewire, private readonly string $name)
    {
        $this->state = new State($livewire, $name);
    }

    // --- The records

    /**
     * Where the records come from: a model, a query, or a relationship of a record.
     *
     * @template TNew of Model
     *
     * @param  class-string<TNew>|Builder<TNew>|Relation<TNew, covariant Model, mixed>|Closure(): (Builder<TNew>|Relation<TNew, covariant Model, mixed>)  $query
     * @return self<TNew>
     */
    public function query(string|Builder|Relation|Closure $query): self
    {
        // Whatever it is about from now on.
        /** @var class-string<Model>|Builder<Model>|Relation<Model, Model, mixed>|Closure $query */
        $this->query = $query;
        $this->source = null;

        return $this;
    }

    /**
     * Changes the query of every record that this table shows or acts on, such as to leave some out.
     *
     * @param  Closure(Builder<TModel>): mixed  $change
     * @return $this
     */
    public function modifyQuery(Closure $change): self
    {
        $this->queryChanges[] = $change;
        $this->source = null;

        return $this;
    }

    /**
     * Rows that don't come from the app's database, such as an array or the answer of an API.
     *
     * @param  iterable<array-key, mixed>|Closure  $rows  A closure can ask for $search, $sort, $descending, $filters, $page and $perPage. What it asks for, it has to do itself
     * @param  string  $key  Which value of a row nobody else has
     * @return self<ArrayRecord>
     */
    public function records(iterable|Closure $rows, string $key = 'id'): self
    {
        $this->rows = $rows;
        $this->rowKey = $key;
        $this->source = null;

        return $this;
    }

    /**
     * @param  Closure  $find  Gets the $key of a row and returns the row, or null. For actions on rows of an API, whose row may be on another page by then
     * @return $this
     */
    public function findRecordUsing(Closure $find): self
    {
        $this->finds = $find;
        $this->source = null;

        return $this;
    }

    // --- Columns

    /**
     * @param  list<Column|ColumnGroup|null|false>  $columns
     * @return $this
     */
    public function columns(array $columns): self
    {
        $this->columns = $this->attach($columns);

        return $this;
    }

    /**
     * More about each record, behind an arrow at the start of its row.
     *
     * @param  list<Column|null|false>  $columns
     * @return $this
     */
    public function details(array $columns): self
    {
        $this->details = $this->attach($columns);

        return $this;
    }

    /**
     * @param  list<Column|ColumnGroup|null|false>  $columns
     * @return list<Column>
     */
    private function attach(array $columns): array
    {
        $all = [];

        foreach (array_filter($columns) as $column) {
            foreach ($column instanceof ColumnGroup ? $column->getColumns() : [$column] as $one) {
                $one->attachTo($this);
                isset($all[$one->getName()]) && throw new InvalidArgumentException("Duo: the table {$this->name}() has two columns called \"{$one->getName()}\". Give one of them another name, with ->state() for its value.");
                $all[$one->getName()] = $one;
            }
        }

        return array_values($all);
    }

    /**
     * Lets people put the columns in an order of their own, in the menu where they also hide and show them.
     *
     * @return $this
     */
    public function movableColumns(bool $movable = true): self
    {
        $this->movesColumns = $movable;

        return $this;
    }

    // --- Search and filters

    /**
     * The search field above the table. It is there as soon as one of the columns is searchable().
     *
     * @param  bool|list<string>  $searchable  More to search in than the columns: ['notes', 'doctor.name']
     * @return $this
     */
    public function searchable(bool|array $searchable = true, ?string $placeholder = null): self
    {
        $this->searchable = $searchable !== false;
        $this->extraSearch = is_array($searchable) ? $searchable : [];
        $this->searchPlaceholder = $placeholder;

        return $this;
    }

    /**
     * @param  list<Filter|null|false>  $filters
     * @return $this
     */
    public function filters(array $filters): self
    {
        $this->filters = array_values(array_filter($filters));

        foreach ($this->filters as $filter) {
            $filter->attachTo($this);
        }

        return $this;
    }

    /**
     * Where the filters are: at the side of the page, in a menu, or above the table. On a phone they always come from below.
     *
     * @param  string  $place  "sheet", "menu" or "above"
     * @param  int<1, 4>|null  $columns  How many filters are beside each other
     * @return $this
     */
    public function filtersIn(string $place, ?int $columns = null): self
    {
        $this->filtersIn = in_array($place, ['sheet', 'menu', 'above'], true) ? $place : throw new InvalidArgumentException("Duo: filters can be in a \"sheet\", in a \"menu\" or \"above\" the table, and not in \"{$place}\".");
        $this->filterColumns = $columns ?? ($place === 'above' ? 4 : 1);

        return $this;
    }

    /**
     * Applies the filters when someone presses a button, instead of at once. For a table that takes long to load.
     *
     * @return $this
     */
    public function filtersOnButton(bool $onButton = true): self
    {
        $this->filtersOnButton = $onButton;

        return $this;
    }

    // --- Order, pages and groups

    /**
     * The order that people see first.
     *
     * @param  string|Closure  $column  A column of the table or of the database, or a closure that gets the query
     * @param  'asc'|'desc'  $direction
     * @return $this
     */
    public function defaultSort(string|Closure $column, string $direction = 'asc'): self
    {
        $this->defaultSort = [$column, $direction];
        $this->source = null;

        return $this;
    }

    /** @return $this */
    public function pages(PageMode $mode): self
    {
        $this->pageMode = $mode;

        return $this;
    }

    /**
     * @param  int  $records  How many there are on a page at first
     * @param  list<int|'all'>|null  $options  What people can choose from. An empty list takes the choice away
     * @return $this
     */
    public function perPage(int $records, ?array $options = null): self
    {
        $this->perPage = $records > 0 ? $records : throw new InvalidArgumentException('Duo: a page needs at least one record. For everything on one page, use ->pages(PageMode::None).');
        $this->perPageOptions = $options ?? $this->perPageOptions;

        return $this;
    }

    /**
     * What people can group the records by.
     *
     * @param  list<Group|string>  $groups
     * @return $this
     */
    public function groups(array $groups): self
    {
        $this->groups = array_map(fn (Group|string $group): Group => is_string($group) ? Group::make($group) : $group, $groups);

        return $this;
    }

    /**
     * Groups the records from the start.
     *
     * @return $this
     */
    public function groupBy(Group|string $group): self
    {
        $group = is_string($group) ? $this->findGroup($group) ?? Group::make($group) : $group;
        $this->defaultGroup = $group->name;

        if ($this->findGroup($group->name) === null) {
            $this->groups[] = $group;
        }

        return $this;
    }

    /**
     * Tabs above the table, each with a part of the records.
     *
     * @param  list<TableTab|null|false>  $tabs
     * @param  string|null  $default  The name of the one that is open at first. Without it, the first one
     * @return $this
     */
    public function tabs(array $tabs, ?string $default = null): self
    {
        $this->tabs = array_values(array_filter($tabs));
        $this->defaultTab = $default;
        $names = array_map(fn (TableTab $tab): string => $tab->name, $this->tabs);
        $twice = array_diff_key($names, array_unique($names));
        $twice === [] || throw new InvalidArgumentException("Duo: the table {$this->name}() has two tabs called \"".reset($twice).'".');
        $default === null || in_array($default, $names, true) || throw new InvalidArgumentException("Duo: the table {$this->name}() has no tab \"{$default}\". It has: ".implode(', ', $names).'.');

        return $this;
    }

    // --- Actions

    /**
     * What people can do with one record. A few are icons at the end of the row. With three or more they are in a menu.
     *
     * @param  list<Action|ActionGroup|null|false>  $actions
     * @param  bool  $inline  Never puts them in a menu
     * @return $this
     */
    public function rowActions(array $actions, bool $inline = false): self
    {
        $this->hasInlineActions = $inline;

        return $this->keepActions('row', $actions);
    }

    /**
     * Above the table, such as one for a new record.
     *
     * @param  list<Action|ActionGroup|null|false>  $actions
     * @return $this
     */
    public function topActions(array $actions): self
    {
        return $this->keepActions('top', $actions);
    }

    /**
     * What people can do with all records that they selected.
     *
     * @param  list<Action|ActionGroup|null|false>  $actions  Mostly a BulkAction
     * @return $this
     */
    public function bulkActions(array $actions): self
    {
        return $this->keepActions('bulk', $actions);
    }

    /**
     * @param  'row'|'top'|'bulk'|'empty'  $kind
     * @param  list<Action|ActionGroup|null|false>  $actions
     * @return $this
     */
    private function keepActions(string $kind, array $actions): self
    {
        $this->actions[$kind] = array_values(array_filter($actions));

        foreach ($this->actions[$kind] as $action) {
            $action->placeAt($kind === 'row'
                ? Place::inList($this->livewire, $this->name, 'row', $this->find(...), prefersIcons: true)
                : Place::inList($this->livewire, $this->name, $kind, fn (): null => null));
            self::tellAboutTable($action, $this);
        }

        return $this;
    }

    private static function tellAboutTable(Action|ActionGroup $action, self $table): void
    {
        if ($action instanceof ActionGroup) {
            array_map(fn (Action|ActionGroup $one) => self::tellAboutTable($one, $table), $action->getActions());
        } elseif ($action instanceof Actions\BulkAction) {
            $action->forTable($table);
        }
    }

    /**
     * Where a click on the row goes.
     *
     * @param  Closure(TModel): ?string  $url
     * @return $this
     */
    public function rowUrl(Closure $url): self
    {
        $this->rowUrl = $url;

        return $this;
    }

    /**
     * Which of the rowActions() a click on the row starts.
     *
     * @return $this
     */
    public function rowAction(string $name): self
    {
        $this->rowAction = $name;

        return $this;
    }

    /**
     * @param  bool|Closure(TModel): bool  $selectable  Whether people can select a record
     * @return $this
     */
    public function selectable(bool|Closure $selectable = true): self
    {
        $this->selectable = $selectable;

        return $this;
    }

    /** @return $this */
    public function selectsAtMost(int $records): self
    {
        $this->selectsAtMost = $records;

        return $this;
    }

    /**
     * Lets people drag the records into an order of their own, or move them with the arrow keys.
     *
     * @param  string|null  $column  A column with a number. For a many-to-many relationship it can be in the table between the two
     * @param  Closure|null  $using  Saves the order in another way. Gets $keys, in their new order
     * @param  bool|string|Closure|null  $authorize  Who may do this: a method of the policy, or a closure. Without it: "reorder" of the policy, or else "update" for the record that is moved
     * @return $this
     */
    public function reorderable(?string $column = 'sort', ?Closure $using = null, bool|string|Closure|null $authorize = null): self
    {
        $this->reorders = $column;
        $this->reordersWith = $using;
        $this->reorderAbility = $authorize;

        return $this;
    }

    // --- Words

    /**
     * What people call the records, for texts such as "No clients yet".
     *
     * @return $this
     */
    public function label(string $one, ?string $many = null): self
    {
        $this->labels = [$one, $many];

        return $this;
    }

    /**
     * What one record is called, for people who can't see the table. Without it, that is the text of the main column.
     *
     * @param  string|Closure(TModel): ?string  $title
     * @return $this
     */
    public function recordTitle(string|Closure $title): self
    {
        $this->recordTitle = $title;

        return $this;
    }

    /** @return $this */
    public function heading(?string $heading, ?string $description = null): self
    {
        [$this->heading, $this->description] = [$heading, $description];

        return $this;
    }

    /**
     * What to show if there is nothing yet. If a search finds nothing, Duo says that itself.
     *
     * @param  'nothing'|'search'|'done'  $picture
     * @param  list<Action|ActionGroup|null|false>  $actions
     * @return $this
     */
    public function emptyState(?string $title = null, ?string $text = null, string $picture = 'nothing', array $actions = []): self
    {
        $this->empty = ['title' => $title, 'text' => $text, 'picture' => $picture];

        return $this->keepActions('empty', $actions);
    }

    // --- How it behaves

    /**
     * Looks for new records every so often. It stops while nobody looks at the page.
     *
     * @return $this
     */
    public function poll(string $every = '10s'): self
    {
        $this->polls = preg_match('/^\d+m?s$/', $every) === 1 ? $every : throw new InvalidArgumentException("Duo: \"{$every}\" isn't how often a table can look. Use \"10s\".");

        return $this;
    }

    /**
     * Shows the page first, and gets the records after that. For a table that takes long to load.
     *
     * @return $this
     */
    public function deferred(bool $isDeferred = true): self
    {
        $this->isDeferred = $isDeferred;

        return $this;
    }

    /** @return $this */
    public function striped(bool $isStriped = true): self
    {
        $this->isStriped = $isStriped;

        return $this;
    }

    /** @return $this */
    public function compact(bool $isCompact = true): self
    {
        $this->isCompact = $isCompact;

        return $this;
    }

    /**
     * Shows the records without anything that changes them: no actions, no fields and no selection.
     *
     * @return $this
     */
    public function readOnly(bool|Closure $isReadOnly = true): self
    {
        $this->isReadOnly = $isReadOnly;

        return $this;
    }

    /**
     * Cards beside each other, instead of rows. Each looks as the row does on a phone.
     *
     * @return $this
     */
    public function cards(bool $isCards = true): self
    {
        $this->isCards = $isCards;

        return $this;
    }

    /**
     * A line in a colour at the start of a row, for what needs attention.
     *
     * @param  Closure(TModel): ?string  $tone  primary, success, warning, error or null
     * @return $this
     */
    public function rowTone(Closure $tone): self
    {
        $this->rowTone = $tone;

        return $this;
    }

    // --- What it remembers

    /**
     * Whether the search, the filters and the page are in the address, so that people can share it. They are, unless you say no.
     *
     * @param  bool|string  $inUrl  A text comes before each name: "clients" gives ?clients_search=ada
     * @return $this
     */
    public function inUrl(bool|string $inUrl = true): self
    {
        $this->url = $inUrl;

        return $this;
    }

    /**
     * Remembers the search, the filters and the order for when someone comes back to the page.
     *
     * @return $this
     */
    public function inSession(bool $inSession = true): self
    {
        $this->inSession = $inSession;

        return $this;
    }

    // --- Your own look

    /**
     * Draws it with a view of your own, which gets the same $table as Duo's.
     *
     * @param  view-string  $view
     * @return $this
     */
    public function customView(string $view): self
    {
        $this->view = $view;

        return $this;
    }

    /**
     * Lets your own view use $row->record. Without this it only gets what is in the cells, so that nothing else can end up in the page by accident.
     *
     * @return $this
     */
    public function exposeRecords(): self
    {
        $this->exposesRecords = true;

        return $this;
    }

    /**
     * Everyone who sees the table may do what is in it, whatever the policy says. For a resource with $needsPolicy = false.
     *
     * @internal
     *
     * @return $this
     */
    public function withoutPolicy(): self
    {
        $this->asksPolicy = false;

        return $this;
    }

    // --- Asking

    public function getName(): string
    {
        return $this->name;
    }

    public function getLivewire(): Component
    {
        return $this->livewire;
    }

    /** @internal Whether they don't come from the database */
    public function hasRows(): bool
    {
        return $this->rows !== null;
    }

    /** @internal */
    public function getSource(): Source
    {
        if ($this->source !== null) {
            return $this->source;
        }

        if ($this->rows !== null) {
            return $this->source = new ArraySource($this->rows, $this->rowKey, $this->finds);
        }

        return $this->source = new EloquentSource(
            $this->query ?? throw new LogicException("Duo: the table {$this->name}() of ".$this->livewire::class.' has no records. Add ->query(Client::class), or ->records([...]).'),
            fn (Builder $query) => array_map(fn (Closure $change): mixed => $this->run($change, ['query' => $query], $query), $this->queryChanges),
            $this->defaultSort === null ? null : $this->sortFirst(...),
            array_filter($this->filters, fn (Filter $filter): bool => $filter instanceof TrashedFilter && $filter->isVisible()) !== [],
        );
    }

    /** @param  Builder<Model>  $query */
    private function sortFirst(Builder $query): void
    {
        [$sort, $direction] = $this->defaultSort ?? ['', 'asc'];

        if ($sort instanceof Closure) {
            $this->run($sort, ['query' => $query, 'direction' => $direction], $query);

            return;
        }

        $column = $this->findColumn($sort);
        $column !== null && $column->isSortable() ? $column->sort($query, $direction) : Sources\DatabaseColumn::sort($query, $sort, $direction);
    }

    /**
     * @param  Builder<Model>|Model|null  $about
     * @param  array<string, mixed>  $named
     */
    private function run(Closure $closure, array $named, Builder|Model|null $about = null): mixed
    {
        return Evaluator::run($closure, [
            ...array_map(fn (mixed $value): Closure => fn (): mixed => $value, $named),
            'livewire' => fn (): Component => $this->livewire,
            'table' => fn (): self => $this,
        ], $about === null ? [] : [$about::class => fn (): Builder|Model => $about], "{$this->name}()");
    }

    /** @return class-string<Model> */
    public function getModel(): string
    {
        return $this->getSource()->getModel()::class;
    }

    /** One of the records that this table can show, whatever the search and the filters are now. */
    public function find(string $key): ?Model
    {
        return $this->found[$key] ??= $this->getSource()->find($key);
    }

    /**
     * Every column there is, also those that this user may not see.
     *
     * @internal
     *
     * @return list<Column>
     */
    public function getAllColumns(): array
    {
        return $this->columns;
    }

    /** @return list<Column> Those that this user may see, also if they hid them */
    public function getColumns(): array
    {
        return array_values(array_filter($this->columns, fn (Column $column): bool => $column->isVisible()));
    }

    /** @return list<Column> */
    public function getDetails(): array
    {
        return array_values(array_filter($this->details, fn (Column $column): bool => $column->isVisible()));
    }

    /** @return list<Filter> */
    public function getFilters(): array
    {
        return array_values(array_filter($this->filters, fn (Filter $filter): bool => $filter->isVisible()));
    }

    private function findColumn(string $name): ?Column
    {
        foreach ([...$this->columns, ...array_merge(...array_map(fn (Column $column): array => $column->getColumns(), $this->columns))] as $column) {
            if ($column->getName() === $name) {
                return $column;
            }
        }

        return null;
    }

    private function findGroup(string $name): ?Group
    {
        foreach ($this->groups as $group) {
            if ($group->name === $name) {
                return $group;
            }
        }

        return null;
    }

    /** @return list<Group> */
    public function getGroups(): array
    {
        return $this->groups;
    }

    /** @return list<TableTab> Those that this user may see */
    public function getTabs(): array
    {
        return array_values(array_filter($this->tabs, fn (TableTab $tab): bool => $tab->isVisible()));
    }

    /** @internal One that someone can see, so that nobody changes what is hidden from them. */
    public function findEditableColumn(string $name): ?EditableColumn
    {
        foreach ([...$this->getShownColumns(), ...$this->getDetails()] as $column) {
            foreach ($column->getColumns() as $one) {
                if ($one instanceof EditableColumn && $one->getName() === $name) {
                    return $one;
                }
            }
        }

        return null;
    }

    /** @internal */
    public function findAction(string $kind, string $name): ?Action
    {
        $action = Finder::find($this->getActions($kind), $name);

        return $action;
    }

    /**
     * @internal
     *
     * @return list<Action|ActionGroup>
     */
    public function getActions(string $kind): array
    {
        $actions = $this->isReadOnly() && $kind !== 'top' ? [] : $this->actions[$kind] ?? [];

        // The table may have got its query after its actions.
        foreach ($this->rows === null ? $actions : [] as $action) {
            $action->about($this->getModel(), $this->labels[0]);
        }

        return $actions;
    }

    /**
     * Every action there is, also those in a group.
     *
     * @internal
     *
     * @param  'row'|'top'|'bulk'|'empty'|null  $kind  Only those
     * @return list<Action>
     */
    public function getAllActions(?string $kind = null): array
    {
        return array_merge(...array_map(Finder::flatten(...), array_values($kind === null ? $this->actions : [$this->actions[$kind]])));
    }

    /**
     * Whether something was said about a click on a row.
     *
     * @internal
     */
    public function hasRowClick(): bool
    {
        return $this->rowUrl !== null || $this->rowAction !== null;
    }

    public function hasInlineActions(): bool
    {
        return $this->hasInlineActions;
    }

    public function isMovingColumns(): bool
    {
        return $this->movesColumns;
    }

    public function isReadOnly(): bool
    {
        return (bool) ($this->isReadOnly instanceof Closure ? $this->run($this->isReadOnly, []) : $this->isReadOnly);
    }

    /**
     * Whether the policy lets this user do something with a record. Asked once for each record, however many columns want to know.
     *
     * @internal
     *
     * @param  string  $asker  What wants to know, for the message if there is no policy
     */
    public function allows(string $ability, Model $record, string $asker): bool
    {
        return ! $this->asksPolicy || $this->allowed["{$ability} {$record->getKey()}"] ??= Guard::of($asker, $record::class, $ability)->for($record)->isAllowed();
    }

    /** @internal */
    public function isAskingPolicy(): bool
    {
        return $this->asksPolicy;
    }

    /** @return array{string, string} */
    public function getLabels(): array
    {
        $one = $this->labels[0] ?? ($this->rows === null ? Str::lower(Str::headline(class_basename($this->getModel()))) : __('duo::tables.record'));

        return [$one, $this->labels[1] ?? ($this->labels[0] === null && $this->rows !== null ? __('duo::tables.records') : Str::plural($one))];
    }

    public function getRecordTitle(Model $record): string
    {
        if ($this->recordTitle !== null) {
            return (string) (is_string($this->recordTitle) ? data_get($record, $this->recordTitle) : $this->run($this->recordTitle, ['record' => $record], $record));
        }

        return trim((string) $this->getMainColumn()?->getPlainText($record)) ?: (string) $record->getKey();
    }

    /** The one that says what a row is about. */
    public function getMainColumn(): ?Column
    {
        $columns = $this->getColumns();

        foreach ([fn (Column $column): bool => $column->getRole() === 'primary', fn (Column $column): bool => $column->isText(), fn (): bool => true] as $test) {
            if ($found = array_find($columns, $test)) {
                return $found;
            }
        }

        return null;
    }

    public function getRowUrl(Model $record): ?string
    {
        return $this->rowUrl === null ? null : Url::safe($this->run($this->rowUrl, ['record' => $record], $record));
    }

    public function getRowAction(): ?string
    {
        return $this->isReadOnly() ? null : $this->rowAction;
    }

    public function getRowTone(Model $record): ?string
    {
        return $this->rowTone === null ? null : $this->run($this->rowTone, ['record' => $record], $record);
    }

    public function isSelectable(?Model $record = null): bool
    {
        if ($this->isReadOnly() || $this->actions['bulk'] === [] || $this->selectable === false) {
            return false;
        }

        return $record === null || $this->selectable === true || $this->run($this->selectable, ['record' => $record], $record);
    }

    /** Whether some records can't be selected, so that "all that match" has to be looked at one by one. */
    public function isSelective(): bool
    {
        return $this->selectable instanceof Closure;
    }

    public function getSelectionLimit(): ?int
    {
        return $this->selectsAtMost;
    }

    public function getHeading(): ?string
    {
        return $this->heading;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    /** @return array{title: string|null, text: string|null, picture: string} */
    public function getEmptyState(): array
    {
        return $this->empty;
    }

    /** @return 'sheet'|'menu'|'above' */
    public function getFiltersIn(): string
    {
        return $this->filtersIn;
    }

    public function getFilterColumns(): int
    {
        return $this->filterColumns;
    }

    public function isFilteringOnButton(): bool
    {
        return $this->filtersOnButton;
    }

    public function getSearchPlaceholder(): ?string
    {
        return $this->searchPlaceholder;
    }

    public function getPolling(): ?string
    {
        return $this->polls;
    }

    public function isDeferred(): bool
    {
        return $this->isDeferred;
    }

    public function isStriped(): bool
    {
        return $this->isStriped;
    }

    public function isCompact(): bool
    {
        return $this->isCompact;
    }

    public function isCards(): bool
    {
        return $this->isCards;
    }

    public function isExposingRecords(): bool
    {
        return $this->exposesRecords;
    }

    public function isInSession(): bool
    {
        return $this->inSession;
    }

    /** What comes before the names in the address, or null if nothing is in there. */
    public function getUrlPrefix(): ?string
    {
        return match (true) {
            $this->url === false => null,
            is_string($this->url) => "{$this->url}_",
            default => $this->name === 'table' ? '' : "{$this->name}_",
        };
    }

    /** @return view-string */
    public function getCustomView(): string
    {
        /** @var view-string */
        return $this->view ?? 'duo::tables.table';
    }

    /** @internal */
    public function hasCustomView(): bool
    {
        return $this->view !== null;
    }

    // --- An order of their own

    public function isReorderable(): bool
    {
        if (($this->reorders === null && $this->reordersWith === null) || $this->isReadOnly()) {
            return false;
        }

        $ability = $this->getReorderAbility();

        // Who may update one record isn't known yet. That is asked when someone moves it.
        return $ability === 'update' || (is_string($ability) && ! $this->asksPolicy) || Guard::of("The table {$this->name}() with ->reorderable()", $this->getModel(), $ability)->isAllowed();
    }

    private function getReorderAbility(): bool|string|Closure
    {
        $policy = $this->rows === null ? Gate::getPolicyFor($this->getModel()) : null;

        return $this->reorderAbility ?? (is_object($policy) && method_exists($policy, 'reorder') ? 'reorder' : 'update');
    }

    public function getReorderColumn(): ?string
    {
        return $this->reorders;
    }

    /**
     * Moves a record to another place among those on the page.
     *
     * @internal
     */
    public function move(string $key, int $position): bool
    {
        $record = $this->isReorderable() && $this->state->isReordering() ? $this->find($key) : null;

        if ($record === null || ($this->getReorderAbility() === 'update' && ! $this->allows('update', $record, "The table {$this->name}() with ->reorderable()"))) {
            return false;
        }

        $keys = array_map(fn (Model $record): string => (string) $record->getKey(), $this->getRecordsOnPage());

        if (! in_array($key, $keys, true)) {
            return false;
        }

        $keys = array_values(array_diff($keys, [$key]));
        array_splice($keys, max(0, min(count($keys), $position)), 0, [$key]);
        $this->reordersWith === null ? $this->getSource()->reorder((string) $this->reorders, $keys) : $this->run($this->reordersWith, ['keys' => $keys]);
        $this->forgetRecords();

        return true;
    }

    // --- Drawing

    /**
     * What a screen may know about it, for a page that draws the table itself. Read-only.
     *
     * @return TableView<TModel>
     */
    public function view(): TableView
    {
        Tables::of($this->livewire)->drawByHand($this);

        return $this->makeView();
    }

    /**
     * @internal
     *
     * @return TableView<TModel>
     */
    public function makeView(): TableView
    {
        /** @var TableView<TModel> */
        return $this->drawnView ??= new TableView($this, $this->state);
    }

    /** Printed by a page: {{ $this->table }}. */
    public function toHtml(): string
    {
        return Tables::of($this->livewire)->draw($this);
    }

    public function getFilterForm(): Form
    {
        return $this->makeFilterForm($this->filtersOnButton ? 'drafts' : 'filters');
    }
}
