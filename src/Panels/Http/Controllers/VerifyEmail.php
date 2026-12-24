<?php

declare(strict_types=1);

namespace Duo\Panels\Http\Controllers;

use Duo\Panels\Panel;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;

/** Where the link in the email leads. Its signature was checked before it got here. */
final class VerifyEmail
{
    public function __invoke(string $id, string $hash): RedirectResponse
    {
        $panel = Panel::get();
        $user = $panel->guard()->user();

        abort_unless(
            $user instanceof MustVerifyEmail
                && hash_equals((string) $user->getAuthIdentifier(), $id)
                && hash_equals(hash('sha256', $user->getEmailForVerification()), $hash),
            403,
        );

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->to($panel->pullIntendedUrl())->with('duo.snackbar', ['message' => __('duo::panels.verified'), 'tone' => 'success']);
    }
}
