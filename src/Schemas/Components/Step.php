<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Duo\Support\Symbol;

/** One step of a wizard. */
final class Step extends Layout
{
    protected string $view = 'duo::schemas.step';

    private string|Closure|null $description = null;

    private Symbol|string|Closure|null $icon = null;

    private function __construct(private readonly string|Closure $label) {}

    public static function make(string|Closure $label): static
    {
        return new self($label);
    }

    /** One line above the fields. */
    public function description(string|Closure|null $description): static
    {
        $this->description = $description;

        return $this;
    }

    /** Instead of the number. */
    public function icon(Symbol|string|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /** Ends with what was filled in so far, so that people can check it before they save. */
    public function summary(): static
    {
        return $this->schema([Summary::make()]);
    }

    /** @internal */
    public function contains(Component $component): bool
    {
        for ($around = $component->getParent(); $around !== null; $around = $around->getParent()) {
            if ($around === $this) {
                return true;
            }
        }

        return false;
    }

    /** @return array{id: string, token: string, label: string, icon: Symbol|string|null, errors: int, conditions: array<string, mixed>, hidden: bool} */
    public function getHead(): array
    {
        return [
            'id' => $this->getId(),
            'token' => $this->getToken(),
            'label' => $this->getLabel(),
            'icon' => $this->evaluate($this->icon),
            'errors' => $this->countErrors(),
            'conditions' => $this->getBrowserConditions(),
            'hidden' => $this->isHiddenInBrowser(),
        ];
    }

    public function getLabel(): string
    {
        return (string) $this->evaluate($this->label);
    }

    protected function props(): array
    {
        $wizard = $this->getParent();

        return ['label' => $this->getLabel(), 'description' => $this->evaluate($this->description), 'columns' => $this->getColumns(), 'first' => $wizard instanceof Wizard && $wizard->isFirst($this)];
    }
}
