<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Duo\Support\Symbol;

/** An icon on its own. */
final class Icon extends Component
{
    protected string $view = 'duo::schemas.icon';

    private string|Closure|null $label = null;

    private string|Closure|null $tone = null;

    private function __construct(private readonly Symbol|string|Closure $icon) {}

    public static function make(Symbol|string|Closure $icon): static
    {
        return new self($icon);
    }

    /** What it means, for people who can't see it. Leave it out if the text beside it says the same. */
    public function label(string|Closure|null $label): static
    {
        $this->label = $label;

        return $this;
    }

    /** @param  'muted'|'primary'|'success'|'warning'|'error'|Closure|null  $tone */
    public function tone(string|Closure|null $tone): static
    {
        $this->tone = $tone;

        return $this;
    }

    protected function props(): array
    {
        return ['icon' => $this->evaluate($this->icon), 'label' => $this->evaluate($this->label), 'tone' => $this->evaluate($this->tone)];
    }
}
