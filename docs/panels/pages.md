# Pages, dashboards and widgets

[All documentation](../README.md)

## A page

```bash
php artisan make:duo-page Reports
```

You get a class and a view. The page is in the menu at once. For a list of records, with pages to add and change them, make a [resource](../resources/resources.md) instead.

```php
// app/Duo/Admin/Pages/Reports.php
namespace App\Duo\Admin\Pages;

use App\Models\Invoice;
use Duo\Panels\Pages\Page;
use Duo\Support\Symbol;

class Reports extends Page
{
    protected static string $view = 'duo.admin.pages.reports';

    protected static string $title = 'Reports';

    protected static Symbol $icon = Symbol::BarChart;

    public string $month = '';

    public static function canAccess(): bool
    {
        return auth()->user()->is_manager;
    }

    protected function getViewData(): array
    {
        return ['total' => Invoice::query()->where('month', $this->month)->sum('amount')];
    }
}
```

```blade
{{-- resources/views/duo/admin/pages/reports.blade.php --}}
<x-duo::page :title="$heading" :$breadcrumbs :$actions>
    <x-slot:actions>
        <x-duo::button icon="download" wire:click="download">Download</x-duo::button>
    </x-slot:actions>

    <x-duo::input label="Month" type="month" wire:model.live="month" />
    <x-duo::stat label="Total" :value="$total" />
</x-duo::page>
```

A page is a [Livewire](https://livewire.laravel.com) component, so everything you know from there works. The view is yours: use Duo's [components](../README.md), or any HTML.

### Actions of a page

`getActions()` returns the buttons beside the title. `:$actions` in the view above draws them.

```php
protected function getActions(): array
{
    return [CreateAction::make()->model(Invoice::class)->schema([TextInput::make('number')->required()])];
}
```

That is a button "New invoice", with its dialog. More about [actions](../actions/actions.md).

### A page with a table

A page with one table needs no view: add the trait `WithTables`, describe the table, and leave `$view` out. [An example](../tables/tables.md#in-a-panel).

### Settings

All are optional. Only a page with a table can do without `$view`. Write them as `protected static`.

| Setting | |
|---|---|
| `$view` | The Blade file. A page with a [table](#a-page-with-a-table) can do without |
| `$title` | In the browser tab and above the page. Without it: the name of the class |
| `$slug` | The address. `'orders/{order}'` works as in a route, and Livewire puts the order in `mount()` |
| `$icon` | From the [icons](../icons.md) |
| `$width` | `Width::Narrow`, `Width::Normal` or `Width::Full` |
| `$cluster` | The [cluster](#pages-that-belong-together) it is in |
| `$layout` | `'duo::panels.focus'` for a page without the menu, for long tasks. Or a layout of your own |
| `$navigationLabel`, `$navigationGroup`, `$navigationParent`, `$navigationSort`, `$inNavigation` | See [Navigation](navigation.md#pages-in-the-menu) |

When a value isn't fixed, use the method with the same name: `getTitle()`, `getHeading()`, `getBreadcrumbs()`, `getWidth()`, `getLayout()`, or the static `getSlug()` and `getNavigationLabel()`.

```php
protected function getTitle(): string
{
    return "Order {$this->order->number}";
}
```

> Keep methods like this one `protected`. The browser can call every **public** method of a Livewire component.

### Who may open it

`canAccess()` decides. If it says no, the page isn't in the menu and answers "403". Duo asks again on **every** request the page makes, so someone who loses a permission also loses the page they still have open.

It is about the page as a whole. In a method that changes something, check that as well: `$this->authorize('delete', $order)`.

### Links to a page

```php
Reports::getUrl();
ViewOrder::getUrl(['order' => 5]);
Reports::getUrl(panel: 'customers'); // when it is in more than one panel
```

### Where pages are found

`discoverPages()` finds every page in `app/Duo/Admin/Pages`, also in folders inside it. Somewhere else, or by hand:

```php
$panel
    ->discoverPages(in: app_path('Shop/Pages'), for: 'App\Shop\Pages')
    ->pages([Reports::class]);
```

`discoverWidgets()` and `discoverClusters()` do the same for widgets and clusters. Clusters in the folder for pages are found too. Livewire components of yours that aren't in `app/Livewire` can be added with `livewireComponents([...])` or `discoverLivewireComponents()`.

## Dashboard

`Dashboard::class` in `pages([...])` is the first page of the panel. It shows widgets in two columns, in one on a phone.

For another title, other columns or more than one dashboard, extend it:

```php
namespace App\Duo\Admin\Pages;

use App\Duo\Admin\Widgets\OpenOrders;
use Duo\Panels\Pages\Dashboard;

class Sales extends Dashboard
{
    protected static string $title = 'Sales';

    protected function getWidgets(): array
    {
        return [OpenOrders::class];
    }

    protected function getColumns(): int
    {
        return 3;
    }
}
```

A class called `Dashboard` takes the first address of the panel. Then remove Duo's own from `pages([...])`.

## Widgets

```bash
php artisan make:duo-widget OpenOrders
```

```php
// app/Duo/Admin/Widgets/OpenOrders.php
namespace App\Duo\Admin\Widgets;

use App\Models\Order;
use Duo\Widgets\Widget;

class OpenOrders extends Widget
{
    protected static string $view = 'duo.admin.widgets.open-orders';

    protected static int $sort = 10;

    protected static int|string $span = 'full';

    public static function canView(): bool
    {
        return auth()->user()->can('viewAny', Order::class);
    }

    protected function getViewData(): array
    {
        return ['count' => Order::query()->where('status', 'open')->count()];
    }
}
```

| Setting | |
|---|---|
| `$view` | The Blade file. It needs one element around everything |
| `$sort` | Low numbers come first |
| `$span` | How many columns it takes on a wide screen, or `'full'` |

`canView()` works like `canAccess()` of a page. Figures, charts and tables with settings of their own come in phase 8 of the [roadmap](../../ROADMAP.md).

## Pages that belong together

A cluster gives pages one place in the menu, a list of links beside them, and the same start of their address. Settings are the usual example.

```bash
php artisan make:duo-cluster Settings
php artisan make:duo-page Company --cluster=Settings
php artisan make:duo-page Billing --cluster=Settings
```

The pages are at `/admin/settings/company` and `/admin/settings/billing`, and `/admin/settings` leads to the first one that someone may open. `canAccess()` on the cluster guards all of them.

The links can be at the start, at the end or above the page: `protected static SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;` on the cluster, or `subNavigationPosition(...)` for the whole panel. On a phone they are always above it.

A page without a cluster can have such links too:

```php
protected function getSubNavigation(): array
{
    return [Orders::class, ReturnedOrders::class];
}
```

## Messages

From any page or widget:

```php
Notification::make('Saved')->success()->send();
```

More about [notifications](../notifications/notifications.md).
