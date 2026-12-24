<?php

declare(strict_types=1);

namespace Duo\Panels\Auth;

use Duo\Panels\Panel;

/** Sends people who are signed in already on to the panel. */
trait ForGuests
{
    public function mountForGuests(): void
    {
        $panel = Panel::get();
        $user = $panel->guard()->user();

        // Someone without access must be able to sign in as someone else.
        if ($user !== null && $panel->allows($user)) {
            $this->redirect($panel->getUrl());
        }
    }
}
