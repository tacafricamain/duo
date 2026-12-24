# Navigation

[All documentation](../README.md)

## Pages in the menu

Every page is in the menu by itself, if the person may open it. These settings of the [page](pages.md) say how:

```php
protected static Symbol $icon = Symbol::ShoppingCart;

protected static string $navigationLabel = 'Orders';

protected static string $navigationGroup = 'Shop';

protected static string $navigationParent = 'Clients';

protected static int $navigationSort = 10;

protected static bool $inNavigation = false;
```

| Setting | |
|---|---|
| `$navigationLabel` | Without it: the title |
| `$navigationGroup` | A heading that several pages share |
| `$navigationParent` | The label of another page. This one is listed below it, once you are there |
| `$navigationSort` | Low numbers come first |
| `$inNavigation` | `false` leaves it out. Pages like `orders/{order}` are never in the menu |

A number beside a page:

```php
public static function getNavigationBadge(): ?int
{
    return Order::query()->where('status', 'open')->count() ?: null;
}

public static function getNavigationBadgeTone(): string
{
    return 'warning'; // error, success, warning, primary or neutral
}
```

This runs on every page of the panel, so keep it quick.

## Groups and other links

```php
use Duo\Panels\Navigation\NavigationGroup;
use Duo\Panels\Navigation\NavigationItem;
use Duo\Support\Symbol;

$panel
    ->navigationGroups([
        'Shop',
        NavigationGroup::make('Reports')->collapsed(),
    ])
    ->navigationItems([
        NavigationItem::make('Website')
            ->url('https://example.com', newTab: true)
            ->icon(Symbol::OpenInNew)
            ->group('Shop')
            ->sort(20)
            ->visible(fn () => auth()->user()->is_manager),
    ]);
```

`navigationGroups` sets the order of the groups. Any group that isn't listed comes after them. `collapsibleNavigationGroups()` lets people fold every group; `collapsible()` does that for one, and `collapsed()` starts it folded. What someone folds stays folded, but the group with the current page is always open.

A link of your own also has `badge(3, 'success')`, `parent('Orders')`, `reload()` for an address that has to load completely, and `activeWhen(fn () => ...)` if the address doesn't tell whether it is the current page.

## A menu entirely of your own

```php
use Duo\Panels\Navigation\Builder;

$panel->navigation(fn (Builder $menu) => $menu
    ->items([Dashboard::class])
    ->group('Shop', [
        Orders::class,
        NavigationItem::make('Website')->url('https://example.com'),
    ]));
```

Pages that someone may not open are still left out. `navigation(false)` removes the menu.

## Where the menu is

```php
use Duo\Panels\Navigation\Sidebar;

$panel->sidebar(Sidebar::Hidden);
```

| | On a wide screen |
|---|---|
| `Sidebar::Rail` | The menu button shrinks the menu to its icons. This is the default |
| `Sidebar::Hidden` | The button hides it |
| `Sidebar::Fixed` | It always stays |
| `topNavigation()` | The menu is in the top bar, with groups as drop-downs. Good for up to seven |

On a tablet or phone the menu is always a drawer behind the menu button.

## The bar at the bottom of a phone

Up to five pages that people need most:

```php
$panel->bottomBar([Dashboard::class, Orders::class, Clients::class]);
```

## The account menu

The round button at the top right has the theme, the [profile](users.md#profile) and "Sign out". Add links with:

```php
$panel->userMenuItems([
    NavigationItem::make('Billing')->url(fn () => Billing::getUrl())->icon(Symbol::CreditCard),
]);
```

`userMenu(false)` removes the button.

## Breadcrumbs

Pages of a cluster have them by themselves. For others, override `getBreadcrumbs()`:

```php
protected function getBreadcrumbs(): array
{
    return ['Orders' => Orders::getUrl(), 'Order 1001' => null];
}
```

`breadcrumbs(false)` removes them from the whole panel.
