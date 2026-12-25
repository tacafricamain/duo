<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;

/** Next to each other, each as wide as it needs to be. Below each other on a phone. Give one ->grow() to let it take what is left. */
final class Flex extends Layout
{
    protected string $view = 'duo::schemas.flex';

    private string|Closure $align = 'start';

    public static function make(): static
    {
        return new self;
    }

    /** @param  'start'|'center'|'end'|Closure  $align  How they line up from top to bottom */
    public function align(string|Closure $align): static
    {
        $this->align = $align;

        return $this;
    }

    protected function props(): array
    {
        return ['align' => $this->evaluate($this->align)];
    }
}
