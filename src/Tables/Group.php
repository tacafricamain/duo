<?php

declare(strict_types=1);

namespace Duo\Tables;

use BackedEnum;
use Closure;
use DateTimeInterface;
use Duo\Support\Evaluator;
use Duo\Tables\Columns\Column;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression as Raw;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Puts records with the same value together, below a heading: Group::make('doctor.name'). */
final class Group
{
    private ?string $label = null;

    private bool $isDate = false;

    private ?Closure $title = null;

    private ?Closure $description = null;

    private bool $isCollapsible = true;

    private bool $startsCollapsed = false;

    private function __construct(public readonly string $name) {}

    /** @param  string  $name  An attribute of the record, or of a relationship: "doctor.name" */
    public static function make(string $name): self
    {
        return new self($name);
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /** One group for each day, for a column that has a time as well. */
    public function date(bool $isDate = true): self
    {
        $this->isDate = $isDate;

        return $this;
    }

    /** @param  Closure  $title  Gets the first $record of the group and its $state, and returns the heading */
    public function title(Closure $title): self
    {
        $this->title = $title;

        return $this;
    }

    /** @param  Closure  $description  Gets the first $record of the group and its $state, and returns a line below the heading */
    public function description(Closure $description): self
    {
        $this->description = $description;

        return $this;
    }

    /** @param  bool  $collapsed  Whether the groups are closed at first */
    public function collapsible(bool $isCollapsible = true, bool $collapsed = false): self
    {
        $this->isCollapsible = $isCollapsible;
        $this->startsCollapsed = $collapsed;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label ?? Str::ucfirst(str_replace(['_', '-'], ' ', Str::snake((string) preg_replace('/\.(name|title|label)$/', '', $this->name))));
    }

    public function isCollapsible(): bool
    {
        return $this->isCollapsible;
    }

    public function startsCollapsed(): bool
    {
        return $this->isCollapsible && $this->startsCollapsed;
    }

    /** The same for all records of a group. */
    public function getKey(Model $record): string
    {
        $value = $this->getState($record);

        return match (true) {
            $value === null => '',
            $this->isDate => Carbon::parse($value)->format('Y-m-d'),
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i:s'),
            is_bool($value) => (string) (int) $value,
            default => (string) $value,
        };
    }

    private function getState(Model $record): mixed
    {
        return data_get($record, $this->name);
    }

    public function getTitle(Model $record): string
    {
        $state = $this->getState($record);

        return match (true) {
            $this->title !== null => (string) $this->evaluate($this->title, $record),
            $state === null || $state === '' => __('duo::tables.none'),
            $this->isDate => Carbon::parse($state)->translatedFormat('l j F Y'),
            $state instanceof DateTimeInterface => Carbon::instance($state)->translatedFormat('j M Y'),
            default => Column::toText($state),
        };
    }

    public function getDescription(Model $record): ?string
    {
        return $this->description === null ? null : $this->evaluate($this->description, $record);
    }

    private function evaluate(Closure $value, Model $record): mixed
    {
        return Evaluator::run($value, ['record' => fn (): Model => $record, 'state' => fn (): mixed => $this->getState($record)], [Model::class => fn (): Model => $record], "Group::make('{$this->name}')");
    }

    /**
     * What to group by in the database.
     *
     * @internal
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>|Expression|string
     */
    public function getExpression(Builder $query): Builder|Expression|string
    {
        $expression = Sources\DatabaseColumn::expression($query, $this->name);

        return $this->isDate && is_string($expression) ? new Raw('date('.$query->getGrammar()->wrap($expression).')') : $expression;
    }
}
