<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Duo\Forms\Concerns\HasOptions;
use Duo\Forms\Concerns\HasRelatedOptions;
use Duo\Schemas\Components\Field;

/** Several from a list that is all in view. */
final class CheckboxList extends Field
{
    use HasOptions {
        getOptions as getGivenOptions;
    }
    use HasRelatedOptions;

    protected string $view = 'duo::forms.checkbox-list';

    private int $listColumns = 1;

    private bool $searchable = false;

    private bool $selectsAll = false;

    /** Puts the options in columns, from tablets up. */
    public function optionColumns(int $columns): static
    {
        $this->listColumns = $columns;

        return $this;
    }

    /** A box above a long list that hides what doesn't match. */
    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    /** A button that ticks everything in view, or nothing. */
    public function selectAll(bool $selectAll = true): static
    {
        $this->selectsAll = $selectAll;

        return $this;
    }

    public function minItems(int $count): static
    {
        return $this->keep('min', $count);
    }

    public function maxItems(int $count): static
    {
        return $this->keep('max', $count);
    }

    public function isMultiple(): bool
    {
        return true;
    }

    /** @return array<array-key, mixed> */
    public function getOptions(): array
    {
        return $this->remember('options', fn (): array => $this->hasRelationship() ? $this->getRelatedOptions() : $this->getGivenOptions());
    }

    protected function getTypeRules(): array
    {
        return $this->hasRelationship() ? ['array', $this->getRelatedRule()] : ['array'];
    }

    protected function getItemRules(): array
    {
        return $this->hasRelationship() ? [] : $this->getChoiceRules();
    }

    protected function props(): array
    {
        return [
            'options' => $this->getFlatOptions(),
            'descriptions' => $this->getDescriptions(),
            'disabledOptions' => $this->getDisabledOptions(),
            'columns' => $this->listColumns,
            'searchable' => $this->searchable,
            'selectsAll' => $this->selectsAll,
        ];
    }
}
