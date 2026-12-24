# What Duo offers

## In short

Duo will do what Filament does: you describe your resources, forms and tables in PHP and get a complete admin panel. It isn't there yet. What you can use **today** is the design system underneath, in any Laravel 13 app. You write your screens as normal Blade or Livewire, and Duo makes them look and behave like a finished product.

## What works today

**A complete look from one colour.** Give it your brand colour. Duo works out every other colour for light and dark, and makes sure that text can be read on all of them.

**More than 60 components.** App shell with navigation, forms, a searchable select, a calendar, tables, dialogs, side sheets, menus, messages, sign-in screen and more. They are plain Blade tags: `<x-duo::button>`.

**A real phone version.** The navigation becomes a bottom bar and a drawer, dialogs fill the screen, the calendar comes up from the bottom, and everything you tap is at least 48 pixels.

**Nothing to build.** No Node, npm, Tailwind or Vite in your app. Composer copies the finished files to your `public` folder. It works on shared hosting.

**Made for Livewire.** `wire:model` works on every field. PHP can open and close dialogs. Buttons show that they are working by themselves. Open menus, tabs and dialogs stay as they were when the page updates.

**Accessible.** Works with only a keyboard and with a screen reader. Every page of the gallery is checked automatically in light and dark, at desktop and phone width.

**Right to left.** Arabic, Hebrew, Persian and Urdu turn the whole layout around.

**Easy to override.** All of Duo's CSS is in a cascade layer, so your own CSS always wins, without `!important`.

**Small.** About 64 KB of CSS and JavaScript before compression, plus fonts. The calendar and the select are only loaded by pages that use them.

## What isn't there yet

| | Comes in |
|---|---|
| `duo:install`, panels, sign-in, password reset, two-factor | Phase 2 |
| Forms described in PHP, with file uploads and repeaters | Phase 3 |
| Actions: a button with a confirmation or form, in one class | Phase 4 |
| Tables described in PHP, with filters, sorting and bulk actions | Phase 5 |
| Resources: list, create, edit and view from one class | Phase 6 |
| Rich text editor, import and export, charts, tenants, plugins | Phases 7 to 11 |

The [roadmap](../ROADMAP.md) has the details, and the [parity list](FILAMENT-PARITY.md) goes through Filament feature by feature.

So today **you still write** the routes, sign-in logic, queries, validation and permissions, as in any Laravel app. Duo has the screens for them, not the logic.

## Does it suit you?

**Use it now if** you build custom Laravel screens and want them to look finished without designing them, or you like the design and want to follow along. Expect names to change before 1.0, and pin the version.

**Use [Filament](https://filamentphp.com) if** you need a panel this month. It is mature and does far more today.

## What will be different from Filament

These are the reasons Duo exists. They are proven in [prototypes](PROTOTYPE-FINDINGS.md), and arrive with the phases above.

- **Take over any screen.** One command turns a generated screen into your own Blade file, while the engine keeps handling search, filters and permissions.
- **Phone first.** Tables turn into lists and forms into full-screen dialogs without extra work.
- **No build step**, also with a custom theme.
- **More included.** Roles, activity log, recycle bin, settings and others are part of the free package.

## What it costs

Nothing. Duo is MIT licensed: use it in commercial and client projects. The fonts and icons are free too, under [their own licences](../THIRD_PARTY_NOTICES.md).
