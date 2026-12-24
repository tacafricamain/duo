<?php

declare(strict_types=1);

namespace Duo\Panels\Http\Controllers;

use Duo\Panels\Auth\EmailChange;
use Duo\Panels\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

/** Where the link leads that was sent to a new email address. */
final class ConfirmEmailChange
{
    public function __invoke(string $token): RedirectResponse
    {
        $panel = Panel::get();
        $user = $panel->guard()->user();
        $changed = $user instanceof Model && EmailChange::confirm($panel, $user, $token);

        return redirect()->to($panel->hasProfile() ? $panel->route('auth.profile') : $panel->getUrl())->with('duo.snackbar', $changed
            ? ['message' => __('duo::panels.email_changed'), 'tone' => 'success']
            : ['message' => __('duo::panels.link_expired'), 'tone' => 'error', 'seconds' => 15]);
    }
}
