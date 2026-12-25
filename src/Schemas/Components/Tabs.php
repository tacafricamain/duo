<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

/** Parts of a form behind tabs. A tab with errors says so. */
final class Tabs extends Layout
{
    protected string $view = 'duo::schemas.tabs';

    private int|Closure $active = 1;

    private ?string $query = null;

    private function __construct(private readonly string|Closure $label) {}

    /** @param  string|Closure  $label  What the tabs are about, for people who hear the page instead of seeing it */
    public static function make(string|Closure $label): static
    {
        return new self($label);
    }

    /** The tab that is open at first. The first is 1. */
    public function active(int|Closure $tab): static
    {
        $this->active = $tab;

        return $this;
    }

    /** Keeps the open tab in the address, so that it survives a reload and can be linked to: ?tab=contact. */
    public function persistInUrl(string $name = 'tab'): static
    {
        $this->query = $name;

        return $this;
    }

    protected function props(): array
    {
        $tabs = [];
        $chosen = $this->query === null ? null : Request::query($this->query);

        foreach ($this->getChildren() as $child) {
            if ($child instanceof Tab && $child->isVisible()) {
                $tabs[] = $child->getHead();
            }
        }

        $active = max(1, min(count($tabs), (int) $this->evaluate($this->active))) - 1;

        foreach ($tabs as $index => $tab) {
            $active = $tab['name'] === $chosen ? $index : $active;
        }

        return ['label' => $this->evaluate($this->label), 'tabs' => $tabs, 'active' => $tabs[$active]['id'] ?? null, 'query' => $this->query];
    }

    /** @internal */
    public function isActive(string $id): bool
    {
        return $this->remember('active', fn (): ?string => $this->props()['active']) === $id;
    }

    /** @internal */
    public static function nameFor(string $label): string
    {
        return Str::slug($label);
    }
}
