<?php

declare(strict_types=1);

namespace Duo\Schemas\Concerns;

use Closure;
use Duo\Schemas\Condition;
use Duo\Schemas\Path;

/**
 * When something is shown, and when it can be changed.
 *
 * There are two kinds. visible() and disabled() are decided on the server, and what they hide never reaches the browser.
 * visibleWhen() and disabledWhen() ask a simple question about another field, which the browser answers at once,
 * without a request. The server asks it again before it saves.
 */
trait HasConditions
{
    /** @var array<string, bool|Closure> */
    protected array $states = [];

    /** @var array<string, list<Condition>> */
    protected array $conditions = [];

    public function visible(bool|Closure $visible = true): static
    {
        $this->states['visible'] = $visible;

        return $this;
    }

    public function hidden(bool|Closure $hidden = true): static
    {
        $this->states['hidden'] = $hidden;

        return $this;
    }

    /** Shown, but it can't be changed and isn't saved. */
    public function disabled(bool|Closure $disabled = true): static
    {
        $this->states['disabled'] = $disabled;

        return $this;
    }

    /** `create`, `edit`, `view`, or a name of your own. See Schema::operation(). */
    public function visibleOn(string ...$operations): static
    {
        return $this->visible(fn (string $operation): bool => in_array($operation, $operations, true));
    }

    public function hiddenOn(string ...$operations): static
    {
        return $this->hidden(fn (string $operation): bool => in_array($operation, $operations, true));
    }

    public function disabledOn(string ...$operations): static
    {
        return $this->disabled(fn (string $operation): bool => in_array($operation, $operations, true));
    }

    /**
     * Shown as soon as another field has this value, without a request:
     * visibleWhen('type', 'company'), visibleWhen('type', ['company', 'charity']), visibleWhen('amount', '>', 100), visibleWhen('has_car').
     *
     * The browser has the field from the start, so don't keep secrets with this. Use visible() for that.
     */
    public function visibleWhen(string $field, mixed ...$is): static
    {
        return $this->when('visible', $field, $is);
    }

    public function hiddenWhen(string $field, mixed ...$is): static
    {
        return $this->when('hidden', $field, $is);
    }

    public function disabledWhen(string $field, mixed ...$is): static
    {
        return $this->when('disabled', $field, $is);
    }

    /** @param  array<array-key, mixed>  $is */
    protected function when(string $state, string $field, array $is): static
    {
        $this->conditions[$state][] = Condition::make($field, array_values($is));

        return $this;
    }

    /**
     * Whether something on the server decides if it is there.
     *
     * @internal
     */
    public function isConditional(): bool
    {
        return isset($this->states['visible']) || isset($this->states['hidden']) || ($this->getParent()?->isConditional() ?? false);
    }

    /** Whether this user may see it at all. */
    public function isVisible(): bool
    {
        return $this->remember('visible', fn (): bool => ($this->getParent()?->isVisible() ?? true)
            && $this->state('visible', true) && ! $this->state('hidden'));
    }

    /** Whether it is on the screen right now. What isn't is neither validated nor saved. */
    public function isShown(): bool
    {
        return $this->remember('shown', fn (): bool => $this->isVisible() && ($this->getParent()?->isShown() ?? true) && ! $this->isHiddenInBrowser());
    }

    public function isDisabled(): bool
    {
        return $this->remember('disabled', fn (): bool => $this->isDisabledForGood() || $this->isDisabledInBrowser() || $this->getParent()?->isDisabled());
    }

    /** Without counting disabledWhen(), which the browser can turn off again. */
    protected function isDisabledForGood(): bool
    {
        return $this->remember('disabledForGood', fn (): bool => ($this->getParent()?->isDisabledForGood() ?? $this->getSchema()->isDisabled()) || $this->state('disabled'));
    }

    protected function isDisabledInBrowser(): bool
    {
        return $this->holds('disabled');
    }

    protected function isHiddenInBrowser(): bool
    {
        return ! $this->holds('visible', true) || $this->holds('hidden');
    }

    protected function state(string $name, bool $default = false): bool
    {
        return (bool) $this->evaluate($this->states[$name] ?? $default);
    }

    /** Whether all conditions of this kind are true. */
    protected function holds(string $state, bool $without = false): bool
    {
        if (! isset($this->conditions[$state])) {
            return $without;
        }

        foreach ($this->conditions[$state] as $condition) {
            if (! $condition->isTrue($this->getSchema()->getRawValue($this->pathOf($condition->field)))) {
                return false;
            }
        }

        return true;
    }

    /**
     * The conditions as the browser needs them.
     *
     * @return array<string, list<array{string, string, string|list<string>|null}>>
     */
    protected function getBrowserConditions(): array
    {
        return array_map(fn (array $conditions): array => array_map(
            fn (Condition $condition): array => [$this->pathOf($condition->field), $condition->operator, $condition->value], $conditions), $this->conditions);
    }

    /** The full state path of a field that is named beside this component. */
    protected function pathOf(string $field): string
    {
        return Path::join($this->getContainerPath(), $field, $this->getSchema()->getStatePath());
    }
}
