# Icons

Duo uses [Material Symbols](https://fonts.google.com/icons), outlined. About 200 are included. They are drawn as SVG in the page, so there is no icon font to load.

### `<x-duo::icon>`

```blade
<x-duo::icon name="calendar_month" />
<x-duo::button icon="add">Add client</x-duo::button>
```

It is 24 pixels, unless you set its `width` and `height` with CSS. Wherever a component has an `icon` setting, use the same `name` from Google's site with underscores. Add `-fill` for the solid version. Navigation switches to the solid one for the current page by itself.

In PHP, the `Symbol` enum completes the names of the included icons in your editor:

```php
use Duo\Support\Symbol;

Symbol::CalendarMonth;
```

## Adding more

```bash
php artisan duo:icon pill rocket_launch pill-fill
```

This saves them in `resources/icons/duo`. Commit that folder. The command needs an internet connection, your site doesn't.

If you use an icon that isn't there, the error message has the command to add it.

## Other icon sets

With [Blade Icons](https://github.com/driesvints/blade-icons) installed, its names work everywhere too, such as `icon="heroicon-o-users"`. Duo looks in its own set first, then in `resources/icons/duo`, then in Blade Icons.

## Icons and screen readers

Icons are always hidden from screen readers. The words come from the text beside them, or from the `label` of an icon button, which is why that setting is required.
