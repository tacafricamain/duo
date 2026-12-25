<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Duo\Support\Symbol;

/** A coloured box with something to notice. */
final class Callout extends Layout
{
    protected string $view = 'duo::schemas.callout';

    private string|Closure|null $title = null;

    private string|Closure $tone = 'primary';

    private Symbol|string|Closure|null $icon = null;

    private function __construct(private readonly string|Closure|null $text) {}

    public static function make(string|Closure|null $text = null): static
    {
        return new self($text);
    }

    public function title(string|Closure|null $title): static
    {
        $this->title = $title;

        return $this;
    }

    /** @param  'primary'|'success'|'warning'|'error'|Closure  $tone */
    public function tone(string|Closure $tone): static
    {
        $this->tone = $tone;

        return $this;
    }

    public function icon(Symbol|string|Closure|null $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    protected function props(): array
    {
        return ['text' => $this->evaluate($this->text), 'title' => $this->evaluate($this->title), 'tone' => $this->evaluate($this->tone), 'icon' => $this->evaluate($this->icon)];
    }
}
