<?php

declare(strict_types=1);

namespace Duo\Schemas\Contracts;

use Duo\Schemas\Schema;

/** Schemas of a Livewire component that aren't one of its methods: those in dialogs that are open now. */
interface HoldsSchemas
{
    /** @return array<string, Schema> By name */
    public function getSchemas(): array;

    /**
     * Called for every value that the browser changes, before it changes.
     *
     * @return bool Whether it belongs to this place, so that nothing outside of it can look different because of it
     */
    public function accepts(string $path): bool;

    /**
     * What looks different since the page was last drawn, as HTML. Null if only drawing the whole page can tell.
     *
     * @param  array<string, array<string, string>>  $known  What finish() returned at the end of the last request
     * @return list<string>|null
     */
    public function drawChanges(array $known): ?array;

    /**
     * Called at the end of a request.
     *
     * @param  bool  $isPageDrawn  Whether the browser gets the whole page
     * @return array{list<string>, array<string, array<string, string>>} HTML that has to go along, and what to remember
     */
    public function finish(bool $isPageDrawn): array;
}
