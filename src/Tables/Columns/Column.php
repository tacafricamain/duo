<?php

declare(strict_types=1);

namespace Duo\Tables\Columns;

use BackedEnum;
use Closure;
use Duo\Support\Evaluator;
use Duo\Support\Icon;
use Duo\Support\Symbol;
use Duo\Support\Url;
use Duo\Tables\Sources\DatabaseColumn;
use Duo\Tables\Summary;
use Duo\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use UnitEnum;

/**
 * One column of a table: which value it shows, and how. Its cells are made as plain text in PHP, because a Blade component
 * for each of them would take longer than everything else together.
 *
 * A column of your own extends this and draws one value in draw(). See make:duo-column.
 */
abstract class Column
{
    protected ?Table $table = null;

    private string|Closure|null $label = null;

    private ?Closure $state = null;

    private mixed $default = null;

    private string|Closure|null $placeholder = null;

    private bool|Closure $visible = true;

    private bool|Closure $hidden = false;

    /** @var bool|list<string>|Closure */
    private bool|array|Closure $searches = false;

    private bool $hasOwnSearch = false;

    private bool|string|Closure $sorts = false;

    private bool $isToggleable = false;

    private bool $isHiddenAtFirst = false;

    private string|Closure|null $url = null;

    private bool $newTab = false;

    private string|Closure|null $tooltip = null;

    private string|Closure|Htmlable|null $description = null;

    private bool $isDescriptionAbove = false;

    private ?string $headerTooltip = null;

    /** @var 'start'|'center'|'end'|null */
    private ?string $align = null;

    private ?string $width = null;

    private ?bool $wraps = null;

    /** @var 'primary'|'secondary'|'extra'|null What it is in a list on a phone */
    private ?string $role = null;

    private string|Closure|null $avatar = null;

    private bool $hasAvatar = false;

    /** @var list<array{'count'|'exists'|'sum'|'avg'|'min'|'max', string, string|null, Closure|null}> */
    private array $aggregates = [];

    /** @var list<Summary> */
    private array $summaries = [];

    /** The heading above this one and those beside it. */
    private ?string $group = null;

    final public function __construct(private readonly string $name)
    {
        if (preg_match('/^[A-Za-z_][\w-]*(\.[\w-]+)*$/', $name) !== 1) {
            throw new InvalidArgumentException("Duo: \"{$name}\" can't be the name of a column. Use letters, digits and _, with dots for a value of a relationship: \"doctor.name\".");
        }

        $this->setUp();
    }

    /** @param  string  $name  An attribute of the record, or of a relationship: "doctor.name" */
    public static function make(string $name): static
    {
        return new static($name);
    }

    /** Settings that every column of this kind starts with. */
    protected function setUp(): void {}

    /** @internal */
    public function attachTo(Table $table): void
    {
        $this->table = $table;
    }

    /**
     * What is in the cell, as HTML. Escape everything that comes from the record: e($state).
     *
     * @param  mixed  $state  Never empty: an empty cell is drawn without asking
     */
    abstract protected function draw(mixed $state, Model $record): string;

    // --- What it says

    /** Without one, the label is made from the name: "created_at" becomes "Created at", and "doctor.name" becomes "Doctor". */
    public function label(string|Closure $label): static
    {
        $this->label = $label;

        return $this;
    }

    /** @param  Closure  $state  Works out the value from the $record. It can't be searched or sorted, unless you say how */
    public function state(Closure $state): static
    {
        $this->state = $state;

        return $this;
    }

    /** The value if there is none. */
    public function default(mixed $default): static
    {
        $this->default = $default;

        return $this;
    }

    /** What to show, a little lighter, if there is nothing to show. */
    public function placeholder(string|Closure|null $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /** Smaller text below the value. */
    public function description(string|Htmlable|Closure|null $description, bool $above = false): static
    {
        $this->description = $description;
        $this->isDescriptionAbove = $above;

        return $this;
    }

    public function tooltip(string|Closure|null $tooltip): static
    {
        $this->tooltip = $tooltip;

        return $this;
    }

    /** An explanation of the column, on its heading. */
    public function headerTooltip(?string $tooltip): static
    {
        $this->headerTooltip = $tooltip;

        return $this;
    }

    /** Makes the value a link. */
    public function url(string|Closure|null $url, bool $newTab = false): static
    {
        $this->url = $url;
        $this->newTab = $newTab;

        return $this;
    }

    // --- Who sees it

    public function visible(bool|Closure $visible = true): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function hidden(bool|Closure $hidden = true): static
    {
        $this->hidden = $hidden;

        return $this;
    }

    /** Lets people hide and show it themselves. */
    public function toggleable(bool $toggleable = true, bool $hidden = false): static
    {
        $this->isToggleable = $toggleable;
        $this->isHiddenAtFirst = $hidden;

        return $this;
    }

    // --- Searching and sorting

    /**
     * Looks in this column when someone searches.
     *
     * @param  bool|list<string>|Closure  $using  Other columns of the database to look in, or a closure that gets $query and $search, which is one word
     * @param  bool  $ownField  Gives the column a search field of its own
     */
    public function searchable(bool|array|Closure $using = true, bool $ownField = false): static
    {
        $this->searches = $using;
        $this->hasOwnSearch = $ownField;

        return $this;
    }

    /** @param  bool|string|Closure  $using  Another column of the database to sort by, or a closure that gets $query and $direction */
    public function sortable(bool|string|Closure $using = true): static
    {
        $this->sorts = $using;

        return $this;
    }

    // --- Its place

    /** @param  'start'|'center'|'end'  $align */
    public function align(string $align): static
    {
        $this->align = $align;

        return $this;
    }

    /** @param  string  $width  As in CSS: "12rem", or "20%" */
    public function width(string $width): static
    {
        $this->width = preg_match('/^[\d.]+(rem|em|px|%|ch)$/', $width) === 1 ? $width : throw new InvalidArgumentException("Duo: \"{$width}\" can't be the width of a column. Use something like \"12rem\" or \"20%\".");

        return $this;
    }

    /** Whether long text goes on on the next line. */
    public function wrap(bool $wraps = true): static
    {
        $this->wraps = $wraps;

        return $this;
    }

    /** The main line when the table is a list, on a phone. Without one, that is the first column with text. */
    public function primary(): static
    {
        $this->role = 'primary';

        return $this;
    }

    /** The second line on a phone. Without one, that is the second column with text. */
    public function secondary(): static
    {
        $this->role = 'secondary';

        return $this;
    }

    /** Also shown on a phone, with its label, below the other two lines. */
    public function onPhone(): static
    {
        $this->role = 'extra';

        return $this;
    }

    /**
     * A round photo in front of the row.
     *
     * @param  string|Closure|null  $url  The attribute with its address, or a closure that returns the address. Without a photo there are the first letters of this column
     */
    public function avatar(string|Closure|null $url = null): static
    {
        $this->avatar = $url;
        $this->hasAvatar = true;

        return $this;
    }

    /** @internal */
    public function inGroup(string $label): static
    {
        $this->group = $label;

        return $this;
    }

    // --- Values that the database works out

    /** How many related records there are: TextColumn::make('visits_count')->counts('visits'). */
    public function counts(string $relationship, ?Closure $modifyQueryUsing = null): static
    {
        return $this->aggregate('count', $relationship, null, $modifyQueryUsing);
    }

    /** Whether there are any: IconColumn::make('visits_exists')->exists('visits'). */
    public function exists(string $relationship, ?Closure $modifyQueryUsing = null): static
    {
        return $this->aggregate('exists', $relationship, null, $modifyQueryUsing);
    }

    /** TextColumn::make('invoices_sum_total')->sums('invoices', 'total'). */
    public function sums(string $relationship, string $column, ?Closure $modifyQueryUsing = null): static
    {
        return $this->aggregate('sum', $relationship, $column, $modifyQueryUsing);
    }

    public function averages(string $relationship, string $column, ?Closure $modifyQueryUsing = null): static
    {
        return $this->aggregate('avg', $relationship, $column, $modifyQueryUsing);
    }

    public function lowest(string $relationship, string $column, ?Closure $modifyQueryUsing = null): static
    {
        return $this->aggregate('min', $relationship, $column, $modifyQueryUsing);
    }

    public function highest(string $relationship, string $column, ?Closure $modifyQueryUsing = null): static
    {
        return $this->aggregate('max', $relationship, $column, $modifyQueryUsing);
    }

    /** @param  'count'|'exists'|'sum'|'avg'|'min'|'max'  $function */
    private function aggregate(string $function, string $relationship, ?string $column, ?Closure $modify): static
    {
        $this->aggregates[] = [$function, $relationship, $column, $modify];

        return $this;
    }

    /** What the whole column adds up to, below the table: Summary::sum(). */
    public function summary(Summary ...$summaries): static
    {
        $this->summaries = array_values($summaries);

        return $this;
    }

    // --- Asking

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        if ($this->label !== null) {
            return (string) $this->evaluate($this->label);
        }

        // "doctor.name" is about the doctor. "settings.nickname" isn't about the settings.
        $parts = explode('.', $this->name);
        $last = array_pop($parts);
        $text = $parts !== [] && in_array($last, ['name', 'title', 'label'], true) ? array_pop($parts) : (string) preg_replace('/_(count|exists)$/', '', $last);

        return Str::ucfirst(str_replace(['_', '-'], ' ', Str::snake($text)));
    }

    /** Whether this user may see it at all. */
    public function isVisible(): bool
    {
        return $this->evaluate($this->visible) && ! $this->evaluate($this->hidden);
    }

    public function isToggleable(): bool
    {
        return $this->isToggleable;
    }

    public function isHiddenAtFirst(): bool
    {
        return $this->isHiddenAtFirst;
    }

    public function isSearchable(): bool
    {
        return $this->searches !== false;
    }

    public function hasOwnSearch(): bool
    {
        return $this->hasOwnSearch && $this->isSearchable();
    }

    public function isSortable(): bool
    {
        return $this->sorts !== false;
    }

    /** @return 'start'|'center'|'end' */
    public function getAlign(): string
    {
        return $this->align ?? $this->getDefaultAlign();
    }

    /** @return 'start'|'center'|'end' */
    protected function getDefaultAlign(): string
    {
        return 'start';
    }

    public function getWidth(): ?string
    {
        return $this->width;
    }

    public function isWrapping(): bool
    {
        return $this->wraps ?? false;
    }

    /** @return 'primary'|'secondary'|'extra'|'status'|null */
    public function getRole(): ?string
    {
        return $this->role;
    }

    /** Whether it could be one of the two lines of text on a phone. */
    public function isText(): bool
    {
        return false;
    }

    public function getHeaderTooltip(): ?string
    {
        return $this->headerTooltip;
    }

    public function getGroup(): ?string
    {
        return $this->group;
    }

    public function hasAvatar(): bool
    {
        return $this->hasAvatar;
    }

    public function getAvatar(Model $record): ?string
    {
        $url = is_string($this->avatar) ? self::read($record, explode('.', $this->avatar)) : $this->evaluate($this->avatar, $record);

        return is_string($url) && $url !== '' ? $url : null;
    }

    /** @return list<Summary> */
    public function getSummaries(): array
    {
        return $this->summaries;
    }

    /** @return list<Column> Itself, or what is inside it */
    public function getColumns(): array
    {
        return [$this];
    }

    // --- The database

    /**
     * What to load together with the records, so that no cell needs a query of its own.
     *
     * @param  Builder<Model>  $query
     */
    public function prepare(Builder $query): void
    {
        $model = $query->getModel();
        $avatar = is_string($this->avatar) ? $this->avatar : '';

        foreach (array_filter([$this->state === null ? $this->name : '', $avatar]) as $name) {
            $relationship = self::relationshipOf($model, $name);
            $relationship === null || $query->with($relationship);
        }

        foreach ($this->aggregates as [$function, $relationship, $column, $modify]) {
            $query->withAggregate($modify === null ? $relationship : [$relationship => $modify], $column ?? '*', $function);
        }
    }

    /**
     * Adds "or this column has the word" to the query.
     *
     * @internal
     *
     * @param  Builder<Model>  $query
     */
    public function search(Builder $query, string $word): void
    {
        if ($this->searches instanceof Closure) {
            $query->orWhere(fn (Builder $query): mixed => $this->evaluate($this->searches, null, ['query' => $query, 'search' => $word]));

            return;
        }

        foreach (is_array($this->searches) ? $this->searches : [$this->name] as $name) {
            DatabaseColumn::search($query, $name, $word);
        }
    }

    /**
     * @internal
     *
     * @param  Builder<Model>  $query
     * @param  'asc'|'desc'  $direction
     */
    public function sort(Builder $query, string $direction): void
    {
        if ($this->sorts instanceof Closure) {
            $this->evaluate($this->sorts, null, ['query' => $query, 'direction' => $direction]);

            return;
        }

        DatabaseColumn::sort($query, is_string($this->sorts) ? $this->sorts : $this->name, $direction);
    }

    /**
     * Adds the value to a query under another name, to count or to sum it. Only if one of the summaries needs that.
     *
     * @internal
     *
     * @param  Builder<Model>  $query
     */
    public function selectValue(Builder $query, string $as): void
    {
        if (array_filter($this->summaries, fn (Summary $summary): bool => $summary->needsValue()) === []) {
            return;
        }

        if ($this->state !== null) {
            throw new LogicException('Duo: '.$this->describe().' works out its value in PHP, so the database can\'t add it up. Use Summary::make(fn ($query) => ...) to say how.');
        }

        if ($this->aggregates === []) {
            DatabaseColumn::selectAs($query, DatabaseColumn::expression($query, $this->name), $as);

            return;
        }

        [$function, $relationship, $column, $modify] = $this->aggregates[0];
        $query->withAggregate(["{$relationship} as {$as}" => $modify ?? fn (): null => null], $column ?? '*', $function);
    }

    /** What to sort records by that don't come from a database. */
    public function getSortValue(Model $record): mixed
    {
        $value = is_string($this->sorts) ? self::read($record, explode('.', $this->sorts)) : $this->getState($record);

        return $value instanceof BackedEnum ? $value->value : $value;
    }

    /** The relationship in "doctor.name", or null if that is something else, such as a value in JSON. */
    public static function relationshipOf(Model $model, string $name): ?string
    {
        $path = [];

        foreach (array_slice(explode('.', $name), 0, -1) as $segment) {
            if (! $model->isRelation($segment)) {
                break;
            }

            $path[] = $segment;
            $model = $model->{$segment}()->getRelated();
        }

        return $path === [] ? null : implode('.', $path);
    }

    // --- Values

    public function getState(Model $record): mixed
    {
        $state = $this->state === null ? self::read($record, explode('.', $this->name)) : $this->evaluate($this->state, $record);

        return self::isEmpty($state) ? $this->evaluate($this->default, $record) : $state;
    }

    /**
     * Follows a path such as "doctor.name". Through a relationship with many records it finds a list.
     *
     * @param  list<string>  $path
     */
    protected static function read(mixed $from, array $path): mixed
    {
        foreach ($path as $index => $name) {
            if ($from === null) {
                return null;
            }

            if ($from instanceof Collection && ! ctype_digit($name)) {
                $rest = array_slice($path, $index);

                return $from->map(fn (mixed $item): mixed => self::read($item, $rest))->flatten()->reject(self::isEmpty(...))->values()->all();
            }

            $from = $from instanceof Model ? $from->{$name} : data_get($from, $name);
        }

        return $from;
    }

    protected static function isEmpty(mixed $state): bool
    {
        return $state === null || $state === '' || $state === [] || ($state instanceof Collection && $state->isEmpty());
    }

    /**
     * Runs a closure of this column. It can ask for $state, $record, $column, $table and $livewire.
     *
     * @param  array<string, mixed>  $more
     */
    public function evaluate(mixed $value, ?Model $record = null, array $more = []): mixed
    {
        if (! $value instanceof Closure) {
            return $value;
        }

        $self = fn (): static => $this;
        $livewire = fn (): ?object => $this->table?->getLivewire();

        return Evaluator::run($value, [
            'record' => fn (): ?Model => $record,
            'state' => fn (): mixed => $record === null ? null : $this->getState($record),
            'column' => $self,
            'table' => fn (): ?Table => $this->table,
            'livewire' => $livewire,
            ...array_map(fn (mixed $item): Closure => fn (): mixed => $item, $more),
        ], [
            Model::class => fn (): ?Model => $record,
            static::class => $self,
            Table::class => fn (): ?Table => $this->table,
            ...(isset($more['query']) ? [$more['query']::class => fn (): mixed => $more['query']] : []),
        ], $this->describe());
    }

    /** For messages to the developer. */
    protected function describe(): string
    {
        return class_basename($this)."::make('{$this->name}')";
    }

    // --- Drawing

    /**
     * The whole cell, without the <td> around it.
     *
     * @internal
     *
     * @param  string|null  $link  HTML that starts a link over the whole row
     */
    public function toCell(Model $record, ?string $link = null, string $linkEnd = '</a>'): string
    {
        $state = $this->getState($record);

        if (self::isEmpty($state)) {
            $placeholder = $this->evaluate($this->placeholder, $record);
            $html = $placeholder === null ? '<span class="duo-none">–</span>' : '<span class="duo-muted">'.e($placeholder).'</span>';
        } else {
            $html = $this->draw($state, $record);
        }

        $url = $this->url === null ? null : Url::safe($this->evaluate($this->url, $record));

        if ($url !== null) {
            $html = '<a class="duo-cell-link" href="'.e($url).'"'.($this->newTab ? ' target="_blank" rel="noopener"' : '').">{$html}</a>";
        }

        // A link can't be in a link. This one is for those who click beside it, or who use the keyboard.
        if ($link !== null) {
            $html = $url === null && ! $this->hasControls() ? $link.$html.$linkEnd : $html.$link.'<span class="duo-sr">'.e($this->getPlainText($record)).'</span>'.$linkEnd;
        }

        $tooltip = $this->evaluate($this->tooltip, $record);

        if ($tooltip !== null) {
            $html = '<span data-duo-tip="'.e($tooltip).'">'.$html.'</span>';
        }

        $description = $this->evaluate($this->description, $record);

        if ($description === null || $description === '') {
            return $html;
        }

        $description = '<span class="duo-cell-note">'.e($description).'</span>';

        return $this->isDescriptionAbove ? $description.$html : $html.$description;
    }

    /** Whether there is something in the cell that people can use, such as a button. */
    protected function hasControls(): bool
    {
        return false;
    }

    /** The cell in words, for labels and for initials. */
    public function getPlainText(Model $record): string
    {
        return self::toText($this->getState($record));
    }

    /** @internal */
    public static function toText(mixed $state): string
    {
        return match (true) {
            $state instanceof UnitEnum => method_exists($state, 'label') ? (string) $state->label() : Str::headline($state->name),
            is_bool($state) => (string) __($state ? 'duo::forms.yes' : 'duo::forms.no'),
            is_iterable($state) => implode(', ', array_map(self::toText(...), [...$state])),
            is_object($state) && ! method_exists($state, '__toString') => (string) json_encode($state),
            default => (string) $state,
        };
    }

    /** What an enum says about itself, or null if it doesn't. */
    protected static function askEnum(mixed $state, string $method): ?string
    {
        $answer = $state instanceof UnitEnum && method_exists($state, $method) ? $state->{$method}() : null;

        return $answer instanceof Symbol ? $answer->value : $answer;
    }

    /** An icon as HTML. The same one is often in every row, so it is only looked up once. */
    protected static function drawIcon(Symbol|string|null $icon, string $class = ''): string
    {
        /** @var array<string, string> $known */
        static $known = [];
        $name = $icon instanceof Symbol ? $icon->value : (string) $icon;

        return $known["{$name} {$class}"] ??= Icon::svg($name, $class)->toHtml();
    }

    /** @return 'primary'|'success'|'warning'|'error'|null */
    protected static function checkTone(?string $tone): ?string
    {
        return $tone === null || in_array($tone, ['primary', 'success', 'warning', 'error'], true) ? $tone : throw new LogicException("Duo: there is no tone \"{$tone}\". Use primary, success, warning or error.");
    }
}
