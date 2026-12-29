<?php

declare(strict_types=1);

namespace Duo\Forms\Components;

use Closure;
use Duo\Forms\Concerns\HasActions;
use Duo\Forms\Concerns\HasOptionDialogs;
use Duo\Forms\Concerns\HasOptions;
use Duo\Forms\Concerns\HasRelatedOptions;
use Duo\Schemas\Components\Field;
use Duo\Schemas\Contracts\FindsOptions;
use LogicException;

/** One or more from a list. */
final class Select extends Field implements FindsOptions
{
    use HasActions, HasOptionDialogs {
        HasOptionDialogs::getOwnActions insteadof HasActions;
    }
    use HasOptions {
        getOptions as getGivenOptions;
        getLabelsFor as getGivenLabelsFor;
        accepts as acceptsGiven;
    }
    use HasRelatedOptions;

    protected string $view = 'duo::forms.select';

    private bool $multiple = false;

    private bool $searchable = false;

    private bool $preload = false;

    private ?Closure $searches = null;

    private ?Closure $labels = null;

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;

        return $this;
    }

    /** Adds a search box. With a relationship the server searches, unless you also use preload(). */
    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    /** Puts every record of the relationship in the page, so that searching needs no request. Good for up to a few hundred. */
    public function preload(bool $preload = true): static
    {
        $this->preload = $preload;

        return $this;
    }

    /**
     * Looks for options somewhere else, such as an API, while someone types.
     *
     * @param  Closure  $search  Gets $search, and returns value => label
     * @param  Closure  $labels  Gets $values, and returns value => label for those that exist. This also decides what is valid
     */
    public function searchUsing(Closure $search, Closure $labels): static
    {
        $this->searches = $search;
        $this->labels = $labels;
        $this->searchable = true;

        return $this;
    }

    /** How many can be chosen. */
    public function minItems(int|Closure $count): static
    {
        return $this->multiple()->keep('min', $count);
    }

    public function maxItems(int|Closure $count): static
    {
        return $this->multiple()->keep('max', $count);
    }

    /** Yes or no, saved as true or false. */
    public function yesNo(?string $yes = null, ?string $no = null): static
    {
        return $this->options(fn (): array => [1 => $yes ?? __('duo::forms.yes'), 0 => $no ?? __('duo::forms.no')])->saveStateUsing(fn (mixed $state): ?bool => $state === null ? null : (bool) $state);
    }

    public function isMultiple(): bool
    {
        return $this->multiple;
    }

    /** Whether the server looks for the options while someone types. */
    private function isRemote(): bool
    {
        return $this->searches !== null || ($this->hasRelationship() && $this->searchable && ! $this->preload);
    }

    /** @return array<array-key, mixed> */
    public function getOptions(): array
    {
        return $this->remember('options', fn (): array => match (true) {
            // Only what is chosen, so that it can be shown.
            $this->isRemote() => $this->getLabelsFor(array_values(array_filter((array) $this->getState(), fn (mixed $value): bool => $value !== null))),
            $this->hasRelationship() => $this->getRelatedOptions(),
            default => $this->getGivenOptions(),
        });
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, string>
     */
    protected function getLabelsFor(array $values): array
    {
        if ($values === []) {
            return [];
        }

        return match (true) {
            $this->labels !== null => (array) $this->evaluate($this->labels, ['values' => $values]),
            $this->isRemote() => $this->getRelatedLabels(array_values($values)),
            default => $this->getGivenLabelsFor($values),
        };
    }

    public function findOptions(string $search): array
    {
        $found = match (true) {
            $this->searches !== null => (array) $this->evaluate($this->searches, ['search' => $search]),
            $this->isRemote() => $this->searchRelated($search),
            default => throw new LogicException('Duo: '.$this->describe().' has all its options in the page.'),
        };

        return array_map(fn (int|string $value, mixed $label): array => [(string) $value, (string) $label], array_keys($found), array_values($found));
    }

    public function accepts(mixed $value): bool
    {
        if (! $this->acceptsGiven($value)) {
            return false;
        }

        foreach ($this->hasRelationship() ? (array) $value : [] as $key) {
            if (! $this->couldBeKey($key)) {
                return false;
            }
        }

        return true;
    }

    protected function getTypeRules(): array
    {
        if ($this->hasRelationship()) {
            return [...($this->multiple ? ['array'] : []), $this->getRelatedRule()];
        }

        if ($this->labels !== null) {
            return [...($this->multiple ? ['array'] : []), function (string $attribute, mixed $value, Closure $fail): void {
                $values = array_values(array_filter((array) $value, fn (mixed $item): bool => $item !== null));

                if (array_diff_key(array_flip($values), $this->getLabelsFor($values)) !== []) {
                    $fail('validation.in')->translate();
                }
            }];
        }

        return $this->multiple ? ['array'] : $this->getChoiceRules();
    }

    protected function getItemRules(): array
    {
        return $this->multiple && ! $this->hasRelationship() && $this->labels === null ? $this->getChoiceRules() : [];
    }

    protected function props(): array
    {
        return [
            'options' => $this->getOptions(),
            'disabledOptions' => $this->getDisabledOptions(),
            'multiple' => $this->multiple,
            'searchable' => $this->searchable,
            'remote' => $this->isRemote() ? ['schema' => $this->getSchema()->getName(), 'token' => $this->getToken()] : null,
            'actions' => $this->viewParts(),
        ];
    }
}
