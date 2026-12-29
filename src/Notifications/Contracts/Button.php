<?php

declare(strict_types=1);

namespace Duo\Notifications\Contracts;

/**
 * A button that can be in a message. A message may be read hours later on another page, so there is no PHP behind it:
 * it opens an address, or sends an event that a Livewire component listens to.
 */
interface Button
{
    /** @return array{label: string, url?: string, newTab?: bool, event?: string, detail?: array<string, mixed>, undo?: string, component?: string} */
    public function toButton(): array;
}
