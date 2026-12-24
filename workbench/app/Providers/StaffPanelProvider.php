<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Duo\Panels\Density;
use Duo\Panels\Navigation\Sidebar;
use Duo\Panels\Panel;
use Duo\Panels\PanelProvider;

/** A second panel, with the menu at the top and another look. */
class StaffPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('staff')
            ->path('staff')
            ->login()
            ->brandName('Staff')
            ->seed('#146c2e')
            ->density(Density::Compact)
            ->sidebar(Sidebar::Hidden)
            ->topNavigation()
            ->discoverPages(in: __DIR__.'/../Staff/Pages', for: 'Workbench\App\Staff\Pages');
    }
}
