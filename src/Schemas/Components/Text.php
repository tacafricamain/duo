<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Duo\Support\Symbol;
use Illuminate\Contracts\Support\Htmlable;

/** A line of text. With a closure it can follow the values of the form: `Text::make(fn (Get $get) => ...)`. */
final class Text extends Component
{
    protected string $view = 'duo::schemas.text';

    private string|Closure|null $tone = null;

    private Symbol|string|Closure|null $icon = null;

    private bool $strong = false;

    private function __construct(private readonly string|Htmlable|Closure $text) {}

    public static function make(string|Htmlable|Closure $text): static
    {
        return new self($text);
    }

    /** @param  'muted'|'primary'|'success'|'warning'|'error'|Closure|null  $tone */
    public function tone(string|Closure|null $tone): static
    {
        $this->tone = $tone;

        return $this;
    }

    public function icon(Symbol|string|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function strong(bool $strong = true): static
    {
        $this->strong = $strong;

        return $this;
    }

    protected function props(): array
    {
        return ['text' => $this->evaluate($this->text), 'tone' => $this->evaluate($this->tone), 'icon' => $this->evaluate($this->icon), 'strong' => $this->strong];
    }
}
