<?php

declare(strict_types=1);

namespace Duo\Panels\Http\Controllers;

use Duo\Panels\Panel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class SignOut
{
    public function __invoke(Request $request): RedirectResponse
    {
        $panel = Panel::get();
        $panel->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to($panel->getLoginUrl() ?? $panel->getUrl());
    }
}
