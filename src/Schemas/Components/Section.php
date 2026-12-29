<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Duo\Schemas\Contracts\Part;
use Duo\Support\Symbol;
use Illuminate\Contracts\Support\Htmlable;

/** A part of the form with a title. */
final class Section extends Layout
{
    protected string $view = 'duo::schemas.section';

    private string|Closure|null $description = null;

    private Symbol|string|Closure|null $icon = null;

    private Htmlable|Closure|null $end = null;

    private bool $collapsible = false;

    private bool|Closure $collapsed = false;

    private function __construct(private readonly string|Closure $title) {}

    public static function make(string|Closure $title): static
    {
        return new self($title);
    }

    public function description(string|Closure|null $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function icon(Symbol|string|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /** Puts something at the end of the title: a button such as Action::make('call'), or a view or other HTML. */
    public function end(Htmlable|Closure|null $end): static
    {
        $this->end = $end;

        return $this;
    }

    protected function parts(): array
    {
        $end = $this->remember('end', fn (): mixed => $this->evaluate($this->end));

        return $end instanceof Part ? [$end] : [];
    }

    /** People can fold it. An error inside unfolds it. */
    public function collapsible(bool $collapsible = true): static
    {
        $this->collapsible = $collapsible;

        return $this;
    }

    /** Folded to begin with. */
    public function collapsed(bool|Closure $collapsed = true): static
    {
        $this->collapsed = $collapsed;
        $this->collapsible = true;

        return $this;
    }

    protected function props(): array
    {
        return [
            'title' => $this->evaluate($this->title),
            'description' => $this->evaluate($this->description),
            'icon' => $this->evaluate($this->icon),
            'end' => $this->parts() === [] ? $this->remember('end', fn (): mixed => $this->evaluate($this->end)) : $this->viewParts()[0] ?? null,
            'level' => min(4, 2 + $this->countAround(self::class)),
            'columns' => $this->getColumns(),
            'collapsible' => $this->collapsible,
            'collapsed' => $this->collapsible && $this->evaluate($this->collapsed),
            'errors' => $this->collapsible ? $this->countErrors() : 0,
        ];
    }
}
