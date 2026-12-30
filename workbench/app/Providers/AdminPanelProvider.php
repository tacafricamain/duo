<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Duo\Panels\Hook;
use Duo\Panels\Navigation\NavigationGroup;
use Duo\Panels\Navigation\NavigationItem;
use Duo\Panels\Pages\Dashboard;
use Duo\Panels\Panel;
use Duo\Panels\PanelProvider;
use Duo\Panels\Widgets\Welcome;
use Duo\Support\Symbol;
use Workbench\App\Admin\Pages\Orders;

/** Uses most of what a panel can do. The browser tests run against it. */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->registration()
            ->passwordReset()
            ->emailVerification()
            ->emailChangeVerification()
            ->profile()
            ->brandName('Acme Clinic')
            ->pages([Dashboard::class])
            ->widgets([Welcome::class])
            ->discoverResources(in: __DIR__.'/../Admin/Resources', for: 'Workbench\App\Admin\Resources')
            ->discoverPages(in: __DIR__.'/../Admin/Pages', for: 'Workbench\App\Admin\Pages')
            ->discoverWidgets(in: __DIR__.'/../Admin/Widgets', for: 'Workbench\App\Admin\Widgets')
            ->navigationGroups(['Clinic', 'Shop', NavigationGroup::make('More')->collapsible()])
            ->navigationItems([
                NavigationItem::make('Gallery')->url('/')->icon(Symbol::Palette)->group('More'),
                NavigationItem::make('Only for the owner')->url('/admin/owner')->visible(false),
            ])
            ->bottomBar([Dashboard::class, Orders::class])
            ->userMenuItems([NavigationItem::make('Gallery')->url('/')->icon(Symbol::Palette)])
            ->renderHook(Hook::NavEnd, fn () => view('workbench::admin.below-menu'))
            ->databaseNotifications()
            ->errorNotifications();
    }
}
