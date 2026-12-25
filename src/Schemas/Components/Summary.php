<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

/** What was filled in so far, as text. In a wizard it has a part for each step. */
final class Summary extends Component
{
    protected string $view = 'duo::schemas.summary';

    protected bool $isWide = true;

    /** @var list<string> */
    private array $without = [];

    public static function make(): static
    {
        return new self;
    }

    /** Leaves out fields, by name. */
    public function without(string ...$fields): static
    {
        $this->without = [...$this->without, ...array_values($fields)];

        return $this;
    }

    protected function props(): array
    {
        $parts = [];

        foreach ($this->getSchema()->getShownFields() as $field) {
            if (! $field->isInSummary() || in_array($field->getName(), $this->without, true)) {
                continue;
            }

            $step = $this->getStep($field);
            $key = $step?->getToken() ?? '';
            $parts[$key] ??= ['step' => $step?->getLabel(), 'token' => $step?->getToken(), 'values' => []];
            $parts[$key]['values'][] = ['label' => $field->getLabel(), 'value' => $field->getText()];
        }

        return ['parts' => array_values($parts)];
    }

    private function getStep(Field $field): ?Step
    {
        for ($around = $field->getParent(); $around !== null; $around = $around->getParent()) {
            if ($around instanceof Step) {
                return $around;
            }
        }

        return null;
    }
}
