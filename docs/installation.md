# Installation

## What you need

- PHP 8.3 or newer
- Laravel 13
- Livewire 4 (installed for you)
- A browser from the last two years: Chrome or Edge 125, Safari 17.5, Firefox 125, or newer

You don't need Node, npm or Tailwind.

## Install from GitHub

Duo isn't on Packagist yet, so tell Composer where to find it first:

```bash
composer config repositories.duo vcs https://github.com/tacafricamain/duo
composer require "duo/duo:0.0.*"
```

Composer copies Duo's CSS, JavaScript and fonts to `public/vendor/duo` as well. It does this again after every update, because a new Laravel app runs `vendor:publish --tag=laravel-assets` in its `composer.json`. If yours doesn't, or if the folder is missing, run it yourself:

```bash
php artisan vendor:publish --tag=duo-assets --force
```

> Use a numbered version, as above. The `main` branch doesn't contain the compiled files.

Before version 1.0 names and settings may change between versions. Read the release notes before you update.

## Try it

Put this in `resources/views/welcome.blade.php` and open your site:

```blade
<x-duo::shell title="Home" brand="My app">
    <x-slot:nav>
        <x-duo::nav-group>
            <x-duo::nav-item href="/" icon="home">Home</x-duo::nav-item>
        </x-duo::nav-group>
    </x-slot:nav>

    <x-duo::page title="It works" description="This is a Duo page.">
        <x-duo::callout tone="success">Everything is in place.</x-duo::callout>
    </x-duo::page>
</x-duo::shell>
```

## In a layout you already have

You don't have to use the shell. Put `<x-duo::head />` in the `<head>` of your own layout and use the components anywhere:

```blade
<!DOCTYPE html>
<html lang="en" data-duo-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My app</title>
    <x-duo::head />
    @vite('resources/css/app.css')
</head>
<body>
    <x-duo::button icon="add">Add client</x-duo::button>
    <x-duo::snackbars />
</body>
</html>
```

Two things matter here:

- `<x-duo::head />` comes **before** your own CSS, so that yours wins.
- `<x-duo::snackbars />` is where messages appear. The shell has it already.

Duo doesn't restyle your other HTML. Add `class="duo-body"` to `<body>` if you want its font, background and text sizes for the whole page.

## Settings

There are three, and you can leave them alone. To change them:

```bash
php artisan vendor:publish --tag=duo-config
```

```php
// config/duo.php
return [
    'color' => env('DUO_COLOR', '#0b57d0'), // your brand colour
    'theme' => env('DUO_THEME', 'system'),  // light, dark or system
    'shadows' => false,                     // true for soft shadows
];
```

You can also just set `DUO_COLOR` and `DUO_THEME` in `.env`. More in [Theming](theming.md).

## Updating and removing

```bash
composer update duo/duo
```

Files of older versions stay in `public/vendor/duo/parts`. They do no harm. To clean up, delete `public/vendor/duo` and publish again.

To remove it: `composer remove duo/duo`, then delete `public/vendor/duo`, and `config/duo.php` if you published it.
