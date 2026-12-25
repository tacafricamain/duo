<?php

declare(strict_types=1);

namespace Duo\Schemas\Components;

use Closure;
use Livewire\Component as LivewireComponent;

/** A Livewire component of its own among the others. It has its own values and requests. */
final class Livewire extends Component
{
    protected string $view = 'duo::schemas.livewire';

    /** @param  array<string, mixed>|Closure  $parameters */
    private function __construct(private readonly string $component, private readonly array|Closure $parameters) {}

    /**
     * @param  class-string<LivewireComponent>|string  $component
     * @param  array<string, mixed>|Closure  $parameters  For its mount()
     */
    public static function make(string $component, array|Closure $parameters = []): static
    {
        return new self($component, $parameters);
    }

    protected function props(): array
    {
        return ['component' => $this->component, 'parameters' => $this->evaluate($this->parameters), 'key' => $this->getToken()];
    }
}
