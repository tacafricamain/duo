<?php

declare(strict_types=1);

namespace Duo\Panels\Http\Controllers;

use Duo\Panels\Panel;
use Illuminate\Http\RedirectResponse;

/** The bare address of a panel that has no page there. It leads to the first page someone may see. */
final class Home
{
    public function __invoke(): RedirectResponse
    {
        $panel = Panel::get();
        $url = $panel->getUrl();

        abort_if($url === $panel->route('home'), 404);

        return redirect()->to($url);
    }
}
