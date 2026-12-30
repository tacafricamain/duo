<?php

declare(strict_types=1);

namespace Duo\Panels\Resources\Concerns;

use Duo\Panels\Resources\Pages\Neighbours;
use Illuminate\Database\Eloquent\Model;

/** Keeps the order of the list, for the buttons "previous" and "next" on the page of one record. */
trait RemembersRecords
{
    /** Livewire calls this at the end of every request. */
    public function dehydrateRemembersRecords(): void
    {
        // Only what was looked up anyway.
        if ($this->getResource()::browsesRecords() && ($table = $this->getTable()) !== null && $table->hasRecords()) {
            Neighbours::remember($this->getResource(), $this->duoParentKeys, array_map(fn (Model $record): string => (string) $record->getKey(), $table->getRecordsOnPage()));
        }
    }
}
