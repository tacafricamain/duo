<?php

declare(strict_types=1);

namespace Duo\Panels;

/** The places on a panel's pages where you can add something: $panel->renderHook(Hook::NavEnd, fn () => view('help')). */
enum Hook: string
{
    /** Inside <head>, after everything else. */
    case Head = 'head';

    /** Above the top bar, for a <x-duo::banner>. */
    case Banner = 'banner';

    /** In the top bar, beside the logo. */
    case TopbarStart = 'topbar-start';

    /** In the top bar, before the account menu. */
    case TopbarEnd = 'topbar-end';

    /** Above the navigation. */
    case NavStart = 'nav-start';

    /** Below the navigation. */
    case NavEnd = 'nav-end';

    /** Above every page. */
    case ContentStart = 'content-start';

    /** Below every page. */
    case ContentEnd = 'content-end';

    /** Above the form when signing in, registering and so on. */
    case AccountStart = 'account-start';

    /** Below that form, for example to sign in in another way. */
    case AccountEnd = 'account-end';
}
