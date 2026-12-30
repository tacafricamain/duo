<?php

declare(strict_types=1);

namespace Duo\Tables;

use Closure;
use Duo\Support\Evaluator;
use Duo\Support\Format;
use Duo\Tables\Columns\Column;
use Duo\Tables\Columns\TextColumn;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * What a whole column adds up to: ->summary(Summary::sum()). It counts everything that matches the search and the filters,
 * and not only this page. With groups there is one for each group too.
 */
final class Summary
{
    private ?string $label = null;

    private ?Closure $formats = null;

    /** @param  'sum'|'avg'|'count'|'range'|'values'|'custom'  $kind */
    private function __construct(private readonly string $kind, private readonly ?Closure $work = null) {}

    public static function sum(): self
    {
        return new self('sum');
    }

    public static function average(): self
    {
        return new self('avg');
    }

    /** How many have something in this column. */
    public static function count(): self
    {
        return new self('count');
    }

    /** The lowest and the highest. */
    public static function range(): self
    {
        return new self('range');
    }

    /** The different values in it, at most so many. */
    public static function values(int $limit = 5): self
    {
        return new self('values', function (Builder $query, string $value) use ($limit): array {
            $found = $query->whereNotNull($value)->distinct()->orderBy($value)->limit($limit + 1)->pluck($value)->all();

            return count($found) > $limit ? [...array_slice($found, 0, $limit), '…'] : $found;
        });
    }

    /** @param  Closure  $work  Gets $query, a query of the database with all matching records, and returns a number or a text */
    public static function make(Closure $work): self
    {
        return new self('custom', $work);
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /** @param  Closure  $format  Gets $state, and returns the text. Without it, numbers look as they do in the column */
    public function format(Closure $format): self
    {
        $this->formats = $format;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label ?? (in_array($this->kind, ['custom', 'values'], true) ? '' : __("duo::tables.{$this->kind}"));
    }

    /** @return list<'sum'|'avg'|'count'|'min'|'max'> What SQL can work out for all summaries together */
    public function getFunctions(): array
    {
        return match ($this->kind) {
            'custom', 'values' => [],
            'range' => ['min', 'max'],
            default => [$this->kind],
        };
    }

    public function needsOwnQuery(): bool
    {
        return $this->work !== null;
    }

    /** Whether it is about the value of the column, and not about something else in the query. */
    public function needsValue(): bool
    {
        return $this->kind !== 'custom';
    }

    /**
     * @internal
     *
     * @param  string  $value  The name that the value of the column has in the query
     */
    public function work(Builder $query, string $value): mixed
    {
        return $this->work === null ? null : Evaluator::run($this->work, ['query' => fn (): Builder => $query, 'value' => fn (): string => $value], [Builder::class => fn (): Builder => $query], 'Summary::make()');
    }

    /**
     * The same for records that don't come from a database.
     *
     * @internal
     *
     * @param  list<mixed>  $values  Without the empty ones
     * @return array<string, mixed>
     */
    public function workWith(array $values): array
    {
        $numbers = array_map(floatval(...), array_filter($values, is_numeric(...)));

        return match ($this->kind) {
            'count' => ['count' => count($values)],
            'sum' => ['sum' => array_sum($numbers)],
            'avg' => ['avg' => $numbers === [] ? null : array_sum($numbers) / count($numbers)],
            'range' => $values === [] ? [] : ['min' => min($values), 'max' => max($values)],
            'values' => ['own' => array_values(array_unique($values, SORT_REGULAR))],
            'custom' => throw new LogicException('Duo: Summary::make() gets a query, and the records of this table don\'t come from a database.'),
        };
    }

    /**
     * The result as text.
     *
     * @internal
     *
     * @param  array<string, mixed>  $results  By the names of getFunctions(), or "own"
     */
    public function write(Column $column, array $results): string
    {
        $texts = array_map(fn (mixed $value): string => $this->writeValue($column, $value), array_filter($results, fn (mixed $value): bool => $value !== null));

        return $texts === [] ? '–' : implode(' – ', array_unique($texts));
    }

    private function writeValue(Column $column, mixed $value): string
    {
        $written = $this->kind !== 'count' && ! is_array($value) && $column instanceof TextColumn ? $column->writeValue($value) : null;

        return match (true) {
            $this->formats !== null => (string) Evaluator::run($this->formats, ['state' => fn (): mixed => $value], [], 'Summary::format()'),
            is_array($value) => implode(', ', array_map(fn (mixed $item): string => $this->writeValue($column, $item), $value)),
            $this->kind === 'count' => Format::number((int) $value),
            $written !== null => $written,
            is_numeric($value) => Format::number($value),
            // The first and the last day of a column with dates.
            $this->kind === 'range' && is_string($value) && strtotime($value) !== false => Carbon::parse($value)->translatedFormat('j M Y'),
            default => (string) $value,
        };
    }
}
