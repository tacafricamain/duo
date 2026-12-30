<?php

declare(strict_types=1);

namespace Duo\Panels\Panel;

use InvalidArgumentException;

/** How the pages of all resources of a panel behave, unless one of them says otherwise. */
trait HasResources
{
    private ?string $resourceCreatePageRedirect = null;

    private ?string $resourceEditPageRedirect = null;

    private bool $databaseTransactions = true;

    /**
     * Where people go after they made a record. Without this: to the page that shows it, or else to the list.
     *
     * @param  'view'|'edit'|'list'  $page
     */
    public function resourceCreatePageRedirect(string $page): self
    {
        $this->resourceCreatePageRedirect = self::knownPage($page);

        return $this;
    }

    /**
     * Where people go after they changed a record. Without this they stay on the page.
     *
     * @param  'view'|'list'  $page
     */
    public function resourceEditPageRedirect(string $page): self
    {
        $this->resourceEditPageRedirect = self::knownPage($page);

        return $this;
    }

    private static function knownPage(string $page): string
    {
        return in_array($page, ['view', 'edit', 'list'], true) ? $page : throw new InvalidArgumentException("Duo: people can go to the page \"view\", \"edit\" or \"list\" of a resource, and not to \"{$page}\".");
    }

    /** Whether everything that a page or an action saves is taken back if a part of it goes wrong. It is, unless you say no. */
    public function databaseTransactions(bool $transactions = true): self
    {
        $this->databaseTransactions = $transactions;

        return $this;
    }

    public function getResourceCreatePageRedirect(): ?string
    {
        return $this->resourceCreatePageRedirect;
    }

    public function getResourceEditPageRedirect(): ?string
    {
        return $this->resourceEditPageRedirect;
    }

    public function hasDatabaseTransactions(): bool
    {
        return $this->databaseTransactions;
    }
}
