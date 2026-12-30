<?php

declare(strict_types=1);

namespace Duo\Schemas;

/** What schemas do unless they say otherwise. A panel changes these for its own pages. */
final class Defaults
{
    public bool $warnsAboutUnsavedChanges = false;

    /** Whether a password field has a button to show what was typed. */
    public bool $revealsPasswords = true;

    /** Whether going to another page keeps this one open until the next is there, as with wire:navigate. */
    public bool $navigates = false;

    /** Whether everything that an action or a page saves is taken back if a part of it goes wrong. */
    public bool $transactions = true;
}
