<?php

declare(strict_types=1);

namespace Duo\Actions\Contracts;

use Duo\Actions\Action;

/** A part of a Livewire component with actions of its own, such as its tables. */
interface HoldsActions
{
    /**
     * @param  string  $owner  The name of the table, for example
     * @param  string  $kind  Which of its lists of actions
     */
    public function findAction(string $owner, string $kind, string $name): ?Action;
}
