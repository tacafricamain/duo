<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Duo\Support\Symbol;

final class Tab extends Layout
{
    protected string $view = 'duo::schemas.tab';

    private Symbol|string|Closure|null $icon = null;

    private string|int|Closure|null $badge = null;

    private string|Closure $badgeTone = 'neutral';

    private function __construct(private readonly string|Closure $label) {}

    public static function make(string|Closure $label): static
    {
        return new self($label);
    }

    public function icon(Symbol|string|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /** A small number or word beside the label. */
    public function badge(string|int|Closure|null $badge, string|Closure $tone = 'neutral'): static
    {
        $this->badge = $badge;
        $this->badgeTone = $tone;

        return $this;
    }

    /**
     * What the row of tabs needs to know.
     *
     * @internal
     *
     * @return array{id: string, name: string, label: string, icon: Symbol|string|null, badge: string|int|null, tone: string, errors: int, conditions: array<string, mixed>, hidden: bool}
     */
    public function getHead(): array
    {
        $label = (string) $this->evaluate($this->label);

        return [
            'id' => $this->getId(),
            'name' => $this->getOwnKey() ?? Tabs::nameFor($label),
            'label' => $label,
            'icon' => $this->evaluate($this->icon),
            'badge' => $this->evaluate($this->badge),
            'tone' => $this->evaluate($this->badgeTone),
            'errors' => $this->countErrors(),
            'conditions' => $this->getBrowserConditions(),
            'hidden' => $this->isHiddenInBrowser(),
        ];
    }

    protected function props(): array
    {
        $tabs = $this->getParent();

        return ['columns' => $this->getColumns(), 'active' => $tabs instanceof Tabs && $tabs->isActive($this->getId())];
    }
}
