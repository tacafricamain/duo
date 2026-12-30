# Panels

[All documentation](../README.md)

A panel is a part of your app with its own address, menu, look and users: an admin panel, a portal for customers, a screen for the workshop. An app can have as many as you like.

## Your first panel

```bash
php artisan duo:install
php artisan make:duo-user
```

The first command makes `app/Providers/Duo/AdminPanelProvider.php`. The second one asks for a name, an email address and a password. Then open `/admin` and sign in.

Everything about the panel is in that one file:

```php
namespace App\Providers\Duo;

use Duo\Panels\Pages\Dashboard;
use Duo\Panels\Panel;
use Duo\Panels\PanelProvider;
use Duo\Panels\Widgets\Welcome;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset()
            ->profile()
            ->seed('#0b57d0')
            ->pages([Dashboard::class])
            ->widgets([Welcome::class])
            ->discoverResources()
            ->discoverPages()
            ->discoverWidgets()
            ->bottomBar([Dashboard::class]);
    }
}
```

What next?

- [Resources](../resources/resources.md): a list of your clients, and pages to add and change them, with one command
- [Pages, dashboards and widgets](pages.md): put something else in it
- [Navigation](navigation.md): the menu, the account menu, the bar at the bottom of a phone
- [Users and signing in](users.md): **who may enter.** Read this before your site goes live
- [Going live](deploying.md): checks and speed

## Another panel

```bash
php artisan make:duo-panel customers
```

Panels don't share pages, menus or looks. `default()` marks the panel that is meant when nothing says which one, for example by a `make:` command. In your code:

```php
use Duo\Panels\Panel;

Panel::current();          // the panel of this request, or null
Panel::get('customers');   // one panel. Without a name: the current one, or else the default
Panel::all();              // all of them
```

## Address

| Method | |
|---|---|
| `id('admin')` | The name in your code and in route names. Keep it once you use it |
| `path('admin')` | The address. `path('')` puts the panel at the start of the site |
| `domain('admin.example.com')`, `domains([...])` | Only on these domains. Links stay on the domain someone is visiting |
| `paths(['login' => 'sign-in'])` | Other addresses for the account pages: `login`, `logout`, `register`, `password-reset`, `email-verification`, `email-change`, `profile` |
| `homeUrl('/')` | Where the logo leads. Without it: the dashboard, or else the first page of the menu that someone may see |

Route names are predictable: `duo.admin.pages.reports`, `duo.admin.auth.login`. For a page, [ask the page](pages.md#links-to-a-page) instead.

### Middleware and routes of your own

```php
use Illuminate\Support\Facades\Route;

$panel
    ->middleware([SetLanguage::class])
    ->authMiddleware([EnsureSubscribed::class], persistent: true)
    ->authenticatedRoutes(fn () => Route::get('/export', ExportController::class)->name('export'));
```

| Method | |
|---|---|
| `middleware([...])` | For every page of the panel |
| `authMiddleware([...])` | Only for pages that need a signed-in user |
| `routes(fn () => ...)` | Routes for everyone, with the panel's address and name in front |
| `authenticatedRoutes(fn () => ...)` | The same, for signed-in users |

A page keeps talking to the server after it has opened. Middleware runs for those later requests only with `persistent: true`. Use that for anything that decides whether someone may be there. Duo's own checks always run.

The address of a route like that is `$panel->route('export')`.

## Look

```php
use Duo\Panels\Density;

$panel
    ->brandName('Example Clinic')
    ->brandLogo('/images/logo.svg', dark: '/images/logo-dark.svg', height: '1.75rem')
    ->favicon('/favicon.png')
    ->seed('#146c2e')
    ->density(Density::Compact);
```

| Method | |
|---|---|
| `brandName('...')` | At the top and in the browser tab. Without it: your app's name |
| `brandLogo('...', dark: '...', height: '2rem')` | The address of a picture, or HTML such as an SVG |
| `favicon('...')` | The icon in the browser tab |
| `seed('#146c2e')` | Your colour. [Every other colour follows from it](../theming.md#your-colour) |
| `colors(['error' => '#b00020'])` | Replaces one of those colours. Give two for light and dark: `['surface' => ['#fafafa', '#101010']]` |
| `font('Inter', '/fonts/inter.css')` | Another font, and the stylesheet that loads it |
| `tokens(['shape-full' => '8px'])` | Any of [Duo's CSS variables](../theming.md#your-own-css), without `--duo-` |
| `density(Density::Compact)` | More on the screen at once. Only with a mouse, so that fingers never miss |
| `shadows()` | Soft shadows around menus and dialogs |
| `darkMode(false)` | Always light |
| `defaultTheme('dark')` | Until someone chooses another: `light`, `dark` or `system` |
| `themeSwitcher(false)` | Takes the choice out of the account menu |
| `maxContentWidth(Width::Full)` | How wide pages get: `Narrow`, `Normal` or `Full`. A page can choose its own |

`brandName`, `brandLogo`, `favicon`, `seed` and `homeUrl` also take a function, for a value that depends on who is signed in:

```php
$panel->seed(fn () => auth()->user()?->company?->color);
```

### Your own CSS and JavaScript

```php
use Duo\Support\Asset;

$panel->assets([
    Asset::vite('resources/css/admin.css'),
    Asset::css('/css/admin.css'),
    Asset::js('/js/admin.js'),
    Asset::js('/js/map.js')->when('[data-map]'),
]);
```

Scripts are modules; add `classic()` for an older one that can't be. With `when()` the browser only downloads a script once a page has something that matches the selector.

### Your own content in between

```php
use Duo\Panels\Hook;

$panel->renderHook(Hook::NavEnd, fn () => view('admin.help'));
$panel->renderHook(Hook::ContentStart, fn () => view('admin.notice'), only: Reports::class);
```

| Place | |
|---|---|
| `Hook::Head` | In `<head>` |
| `Hook::Banner` | Above everything |
| `Hook::TopbarStart`, `Hook::TopbarEnd` | In the top bar |
| `Hook::NavStart`, `Hook::NavEnd` | Above and below the menu |
| `Hook::ContentStart`, `Hook::ContentEnd` | Above and below a page |
| `Hook::AccountStart`, `Hook::AccountEnd` | Above and below the form when signing in or registering |

Text is escaped. Return a view, or an `HtmlString`, for HTML.

## Resources

A [resource](../resources/resources.md) is a list and the pages of a record from one class. `discoverResources()` finds every one in `app/Duo/Admin/Resources`. Somewhere else, or by hand:

```php
$panel
    ->discoverResources(in: app_path('Shop/Resources'), for: 'App\Shop\Resources')
    ->resources([ClientResource::class]);
```

These count for all resources in the panel. A page of a resource can still [decide for itself](../resources/pages.md#what-happens-when-someone-saves).

```php
$panel
    ->resourceCreatePageRedirect('edit') // after adding a record: 'list', 'view' or 'edit'
    ->resourceEditPageRedirect('list'); // after changing one: 'list' or 'view'. Without it, people stay
```

Whatever a page or a dialog saves is one database transaction: if a part of it goes wrong, nothing is saved. `databaseTransactions(false)` turns that off for the whole panel. A form or an action can still ask for it.

## Forms

These count for every [form](../forms/forms.md) in the panel. A form or field can still decide for itself.

```php
$panel
    ->unsavedChangesAlerts() // asks before someone leaves a form with changes
    ->revealablePasswords(false); // no button to show a password, also when signing in
```

## Notifications

```php
$panel
    ->databaseNotifications() // a bell with what someone may have missed
    ->databaseNotificationsPolling(60) // looks every minute instead of every 30 seconds
    ->broadcasting(); // shows them at once, if your app broadcasts
```

It needs one table. [How to set it up](../notifications/notifications.md#the-list-behind-the-bell).

## When something goes wrong

A page that doesn't exist, isn't allowed or fails looks like the rest of the panel. While `APP_DEBUG` is on, failures show Laravel's page instead, because it tells you more. `errorPages(false)` leaves all of them to Laravel.

A **click** that fails shows a short message, and what someone typed stays. The same happens without a connection. This too is off while debugging. `errorNotifications()` turns it on, and `errorNotifications(false)` off, everywhere.

```php
$panel
    ->errorNotification(429, 'You are going too fast. Wait a moment.')
    ->errorNotification(404, null); // says nothing
```

## Pages without a reload

Links within the panel change the page without loading everything again, as in an app. `spa(false)` turns that off. For some addresses only, with `*` for anything:

```php
$panel->spaUrlExceptions(['/admin/files/*']);
```

For one link, add `data-duo-reload` to it.

A script that must run on every page has to listen for `livewire:navigated` instead of `DOMContentLoaded`.
