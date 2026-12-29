<?php

declare(strict_types=1);

namespace Duo\Actions;

use Duo\Notifications\Contracts\Button;

/** @internal */
final class UndoButton implements Button
{
    public function __construct(private readonly string $token, private readonly ?object $livewire) {}

    public function toButton(): array
    {
        $component = $this->livewire !== null && method_exists($this->livewire, 'getId') ? (string) $this->livewire->getId() : '';

        return ['label' => __('duo::actions.undo'), 'undo' => $this->token, 'component' => $component];
    }
}
