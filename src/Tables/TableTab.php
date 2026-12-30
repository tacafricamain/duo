<?php

declare(strict_types=1);

namespace Duo\Tables;

use Closure;
use Duo\Support\Evaluator;
use Duo\Support\Symbol;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

/**
 * A part of the records, one click away: tabs above the table.
 *
 *     TableTab::make('open')->query(fn (Builder $query) => $query->whereNull('closed_at'))->counts()
 */
final class TableTab
{
    private string|Closure|null $label = null;

    private Symbol|string|null $icon = null;

    private string|int|Closure|null $badge = null;

    /** @var 'error'|'success'|'warning'|'primary'|'neutral' */
    private string $badgeTone = 'neutral';

    private bool $counts = false;

    private ?Closure $query = null;

    private ?Closure $matches = null;

    private bool|Closure $visible = true;

    private function __construct(public readonly string $name)
    {
        preg_match('/^[A-Za-z][\w-]*$/', $name) === 1 || throw new InvalidArgumentException("Duo: \"{$name}\" can't be the name of a tab. Use letters, digits, _ and -, and ->label('...') for what people read.");
    }

    /** @param  string  $name  Also in the address of the page: ?tab=open */
    public static function make(string $name): self
    {
        return new self($name);
    }

    public function label(string|Closure $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function icon(Symbol|string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /** @param  Closure  $query  Changes the $query, so that only the records of this tab are left. Without it, the tab has all of them */
    public function query(Closure $query): self
    {
        $this->query = $query;

        return $this;
    }

    /** @param  Closure  $matches  Whether a $record is in this tab, for a table whose records don't come from a database */
    public function matches(Closure $matches): self
    {
        $this->matches = $matches;

        return $this;
    }

    /**
     * A short text or a number behind the label. Null shows none.
     *
     * @param  'error'|'success'|'warning'|'primary'|'neutral'  $tone
     */
    public function badge(string|int|Closure|null $badge, string $tone = 'neutral'): self
    {
        $this->badge = $badge;
        $this->badgeTone = $tone;

        return $this;
    }

    /**
     * Shows how many records are in the tab. The database counts them each time that the table is drawn.
     *
     * @param  'error'|'success'|'warning'|'primary'|'neutral'  $tone
     */
    public function counts(bool $counts = true, string $tone = 'neutral'): self
    {
        $this->counts = $counts;
        $this->badgeTone = $tone;

        return $this;
    }

    public function visible(bool|Closure $visible = true): self
    {
        $this->visible = $visible;

        return $this;
    }

    // --- Asking

    public function getLabel(): string
    {
        return (string) ($this->evaluate($this->label) ?? Str::ucfirst(str_replace(['_', '-'], ' ', Str::snake($this->name))));
    }

    public function getIcon(): ?string
    {
        return $this->icon instanceof Symbol ? $this->icon->value : $this->icon;
    }

    public function isVisible(): bool
    {
        return (bool) $this->evaluate($this->visible);
    }

    public function isCounting(): bool
    {
        return $this->counts;
    }

    public function getBadge(): string|int|null
    {
        return $this->evaluate($this->badge);
    }

    /** @return 'error'|'success'|'warning'|'primary'|'neutral' */
    public function getBadgeTone(): string
    {
        return $this->badgeTone;
    }

    /**
     * @internal
     *
     * @param  Builder<Model>  $query
     */
    public function apply(Builder $query): void
    {
        $this->query === null || Evaluator::run($this->query, ['query' => fn (): Builder => $query, 'tab' => fn (): self => $this], [$query::class => fn (): Builder => $query], $this->describe());
    }

    /** @internal */
    public function keeps(Model $record): bool
    {
        if ($this->matches === null) {
            return $this->query === null ? true : throw new LogicException('Duo: '.$this->describe().' needs ->matches(fn ($record) => ...), because the records of this table don\'t come from a database.');
        }

        return (bool) Evaluator::run($this->matches, ['record' => fn (): Model => $record, 'tab' => fn (): self => $this], [Model::class => fn (): Model => $record], $this->describe());
    }

    private function evaluate(mixed $value): mixed
    {
        return $value instanceof Closure ? Evaluator::run($value, ['tab' => fn (): self => $this], [], $this->describe()) : $value;
    }

    private function describe(): string
    {
        return "TableTab::make('{$this->name}')";
    }
}
