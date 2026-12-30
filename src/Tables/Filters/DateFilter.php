<?php

declare(strict_types=1);

namespace Duo\Tables\Filters;

use Carbon\CarbonImmutable;
use Duo\Forms\Components\DatePicker;
use Duo\Schemas\Components\Component;
use Duo\Schemas\Components\Fieldset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Keeps the records between two days. Either of them can be left empty. */
final class DateFilter extends ColumnFilter
{
    public function hasSchema(): bool
    {
        return true;
    }

    public function toComponent(): Component
    {
        $default = (array) $this->getDefault();

        return Fieldset::make($this->getLabel())->statePath($this->getName())->columns(['default' => 2])->schema([
            DatePicker::make('from')->label(__('duo::tables.from'))->default($default['from'] ?? null),
            DatePicker::make('until')->label(__('duo::tables.until'))->default($default['until'] ?? null),
        ]);
    }

    /** @return array{CarbonImmutable|null, CarbonImmutable|null} */
    private function getDays(mixed $state): array
    {
        $read = fn (string $key): ?CarbonImmutable => is_array($state) && is_string($state[$key] ?? null) && $state[$key] !== ''
            ? rescue(fn (): CarbonImmutable => CarbonImmutable::parse($state[$key]), report: false)
            : null;

        return [$read('from')?->startOfDay(), $read('until')?->startOfDay()];
    }

    /** @param  Builder<Model>  $query */
    protected function change(Builder $query, mixed $state): void
    {
        [$from, $until] = $this->getDays($state);

        // The whole of the last day too, and without a function around the column, so that an index still helps.
        $this->where($query, fn (Builder $query, string $column) => $query
            ->when($from, fn (Builder $query) => $query->where($column, '>=', $from?->toDateString()))
            ->when($until, fn (Builder $query) => $query->where($column, '<', $until?->addDay()->toDateString())));
    }

    protected function fits(Model $record, mixed $state): bool
    {
        [$from, $until] = $this->getDays($state);
        $value = $this->valueOf($record);
        $date = $value === null ? null : rescue(fn (): CarbonImmutable => CarbonImmutable::parse($value), report: false);

        return $date !== null && ($from === null || $date >= $from) && ($until === null || $date < $until->addDay());
    }

    protected function describeState(mixed $state): ?string
    {
        [$from, $until] = array_map(fn (?CarbonImmutable $day): ?string => $day?->translatedFormat('j M Y'), $this->getDays($state));

        return match (true) {
            $from !== null && $until !== null => "{$this->getLabel()}: {$from} – {$until}",
            $from !== null => (string) __('duo::tables.since', ['label' => $this->getLabel(), 'date' => $from]),
            $until !== null => (string) __('duo::tables.up_to', ['label' => $this->getLabel(), 'date' => $until]),
            default => null,
        };
    }
}
