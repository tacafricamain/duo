<?php

declare(strict_types=1);

namespace Duo\Tables\Contracts;

/**
 * Remembers which columns someone chose to see. Duo keeps that in the app's cache for people who signed in, and in the
 * session for everyone else. To keep it somewhere else, bind a class of your own to this in a service provider.
 *
 * @phpstan-type Choice array{known: list<string>, shown: list<string>, order: list<string>}
 */
interface ColumnChoices
{
    /**
     * @param  string  $table  The Livewire component and the name of the table
     * @return Choice|null
     */
    public function get(string $table): ?array;

    /** @param  Choice  $choice */
    public function put(string $table, array $choice): void;
}
