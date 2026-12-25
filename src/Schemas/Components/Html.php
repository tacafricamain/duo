<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Illuminate\Contracts\Support\Htmlable;

/**
 * HTML of your own. Plain text is escaped, so a value from a customer can't bring in a script by accident.
 * To say that HTML is safe, make it an HtmlString or a view.
 */
final class Html extends Component
{
    protected string $view = 'duo::schemas.html';

    private function __construct(private readonly string|Htmlable|Closure $html) {}

    public static function make(string|Htmlable|Closure $html): static
    {
        return new self($html);
    }

    protected function props(): array
    {
        return ['html' => $this->evaluate($this->html)];
    }
}
