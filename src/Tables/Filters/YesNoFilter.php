<?php

declare(strict_types=1);

namespace Duo\Tables\Filters;

use Closure;
use Duo\Forms\Components\Select;
use Duo\Schemas\Components\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Yes, no, or either of them. */
final class YesNoFilter extends ColumnFilter
{
    private bool $asksIfFilled = false;

    private ?Closure $yesQuery = null;

    private ?Closure $noQuery = null;

    private ?string $yes = null;

    private ?string $no = null;

    private ?string $any = null;

    /** Yes if there is something in the column, such as a date in confirmed_at. */
    public function filled(bool $asksIfFilled = true): static
    {
        $this->asksIfFilled = $asksIfFilled;

        return $this;
    }

    /** @param  Closure  $yes  Changes the $query if the answer is yes */
    public function queries(Closure $yes, Closure $no): static
    {
        $this->yesQuery = $yes;
        $this->noQuery = $no;

        return $this;
    }

    /** What to choose from, instead of "Yes", "No" and "All". */
    public function labels(string $yes, string $no, ?string $any = null): static
    {
        [$this->yes, $this->no, $this->any] = [$yes, $no, $any];

        return $this;
    }

    public function getDefault(): mixed
    {
        $default = parent::getDefault();

        return $default === null ? null : (string) (int) (bool) $default;
    }

    protected function makeField(): Field
    {
        return Select::make($this->getName())->options($this->getOptions())->placeholder($this->any ?? __('duo::tables.all'));
    }

    /** @return array<int, string> */
    private function getOptions(): array
    {
        return [1 => $this->yes ?? __('duo::forms.yes'), 0 => $this->no ?? __('duo::forms.no')];
    }

    /** @param  Builder<Model>  $query */
    protected function change(Builder $query, mixed $state): void
    {
        $isYes = (bool) $state;
        $own = $isYes ? $this->yesQuery : $this->noQuery;

        if ($own !== null) {
            $this->evaluate($own, $state, $query);

            return;
        }

        $this->where($query, fn (Builder $query, string $column) => $this->asksIfFilled ? $query->whereNull($column, not: $isYes) : $query->where($column, $isYes));
    }

    protected function fits(Model $record, mixed $state): bool
    {
        $value = $this->valueOf($record);

        return ($this->asksIfFilled ? $value !== null : (bool) $value) === (bool) $state;
    }

    protected function describeState(mixed $state): string
    {
        return $this->getLabel().': '.$this->getOptions()[(int) (bool) $state];
    }
}
