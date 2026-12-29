<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use LogicException;

/** A long form in steps. The next step opens when the fields of this one are right. */
final class Wizard extends Layout
{
    protected string $view = 'duo::schemas.wizard';

    private bool $skippable = false;

    private string|Closure|null $submitLabel = null;

    private function __construct(private readonly string|Closure $label) {}

    /** @param  string|Closure  $label  What the steps are for, for people who hear the page instead of seeing it */
    public static function make(string|Closure $label): static
    {
        return new self($label);
    }

    /** Lets people open any step, in any order. Everything is still checked at the end. */
    public function skippable(bool $skippable = true): static
    {
        $this->skippable = $skippable;

        return $this;
    }

    /** The text on the button of the last step. */
    public function submitLabel(string|Closure $label): static
    {
        $this->submitLabel = $label;

        return $this;
    }

    /** @return list<Step> Also those that the browser hides for now */
    private function getSteps(): array
    {
        $steps = [];

        foreach ($this->getChildren() as $child) {
            $child instanceof Step || throw new LogicException('Duo: a wizard can only have steps in it: Step::make(...).');
            $child->isVisible() && $steps[] = $child;
        }

        return $steps;
    }

    /**
     * Whether the fields in a step are right. Shows what is wrong if they aren't.
     *
     * @internal
     */
    public function checkStep(string $token): bool
    {
        foreach ($this->getSteps() as $step) {
            if ($step->getToken() === $token) {
                $this->getSchema()->check(array_values(array_filter($this->getSchema()->getShownFields(), fn (Field $field): bool => $step->contains($field))));

                return true;
            }
        }

        return false;
    }

    /** @internal */
    public function isFirst(Step $step): bool
    {
        foreach ($this->getSteps() as $other) {
            if ($other->isShown()) {
                return $other === $step;
            }
        }

        return false;
    }

    protected function props(): array
    {
        return [
            'label' => $this->evaluate($this->label),
            'steps' => array_map(fn (Step $step): array => $step->getHead(), $this->getSteps()),
            'skippable' => $this->skippable,
            'submitLabel' => $this->evaluate($this->submitLabel) ?? $this->getSchema()->getSubmitLabel() ?? __('duo::forms.save'),
            'extraSubmits' => $this->getSchema()->getExtraSubmits(),
            'schemaName' => $this->getSchema()->getName(),
            'canSubmit' => ! $this->isDisabled(),
        ];
    }
}
