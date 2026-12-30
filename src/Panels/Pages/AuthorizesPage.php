<?php

declare(strict_types=1);

namespace Duo\Panels\Pages;

/** In a trait, so that a page can have a boot() of its own without switching this off. */
trait AuthorizesPage
{
    /** Livewire runs this before anything else, for the first request and for every later one. */
    final public function bootAuthorizesPage(): void
    {
        $this->authorizePage();
    }

    /** @internal A page about one record also has to find it first. */
    protected function authorizePage(): void
    {
        abort_unless(static::isAllowed(), 403);
    }
}
