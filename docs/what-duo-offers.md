# What Duo offers

## In short

Duo does what Filament does: you describe your resources, forms and tables in PHP and get a complete admin panel. It isn't all there yet, but the heart of it is. **Today** you can use the panel itself, with sign-in, menu and dashboard, resources with a list and pages to add, change and look at a record, tables, forms, buttons, dialogs and notifications, and the design system. Screens of your own are normal Blade or Livewire, and Duo makes them look and behave like a finished product.

## What works today

**A panel in three commands.** Install, make a user, sign in. You get a dashboard, a menu that builds itself from your pages, and an account menu. An app can have several panels, each with its own address, users and look. [More](panels/panels.md)

**A list and its pages from one command.** `make:duo-resource Client --generate` looks at your database, and writes a class with fields, columns and filters, a policy and a test. You have a list that people can search, and pages to add and to change a client. [More](resources/resources.md)

**Take over any screen.** `duo:eject` makes a list or a form your own Blade file, with your columns and fields already in it. Duo keeps handling search, filters and permissions. Delete the file, and Duo's own is back. [More](resources/own-view.md)

**Everything for signing in.** Sign-in, registration, forgotten passwords, confirming email addresses, a profile page. It limits attempts, never tells a stranger who has an account, and keeps everyone out until you say who may enter. [More](panels/users.md)

**Pages from one command.** `make:duo-page` gives you a class and a view. Who may open it, where it is in the menu and how wide it gets are one line each. [More](panels/pages.md)

**Tables in PHP.** Say which columns there are. Duo finds the records, and people search, sort, filter, group and select them, change a cell in its place, choose their columns and put records in order. On a phone the table is a list, without extra work. It is quick with a million records too. It works in any Livewire component, also without a panel. [More](tables/tables.md)

**Forms in PHP.** Say which fields there are. Duo draws them, fills them from your model, checks what people type and saves it, with related records. Fields can show, hide and require each other without a request. There are sections, tabs and steps. It works in any Livewire component, also without a panel. [More](forms/forms.md)

**Buttons and dialogs in PHP.** One object says how a button looks, who may use it, what it asks first and what it does. Dialogs can have a form or steps, and open other dialogs. Creating, editing, viewing, copying, deleting and restoring a record are ready to use. [More](actions/actions.md)

**Undo.** After deleting, the message has an "Undo" button. Small changes, such as a star, show at once and go back if the server refuses.

**Nobody misses anything.** Messages survive a redirect and show above dialogs. A bell in the panel keeps what someone should still read. It works without a websocket, and faster with one. [More](notifications/notifications.md)

**Checked twice.** Your policies decide who sees a button, and are asked again when it is pressed. If you forget one, Duo tells you while you are developing. A record that isn't for this user can't be reached by typing its address either.

**Tests that say what a person does.** `fillForm()`, `searchTable()` and `callAction()` work in Pest and PHPUnit, and refuse what that person couldn't do. [More](testing.md)

**Nothing jumps while you type.** When a field changes something else, only that part is sent and drawn again, also in a long form.

**Quick, also on a bad connection.** Links change the page without a reload. When the connection drops, what someone typed is still there.

**A complete look from one colour.** Give it your brand colour. Duo works out every other colour for light and dark, and makes sure that text can be read on all of them.

**More than 60 components.** App shell with navigation, forms, a searchable select, a calendar, tables, dialogs, side sheets, menus, messages, sign-in screen and more. They are plain Blade tags: `<x-duo::button>`.

**A real phone version.** The navigation becomes a bottom bar and a drawer, dialogs fill the screen, the calendar comes up from the bottom, and everything you tap is at least 48 pixels.

**Nothing to build.** No Node, npm, Tailwind or Vite in your app. Composer copies the finished files to your `public` folder. It works on shared hosting.

**Made for Livewire.** `wire:model` works on every field. PHP can open and close dialogs. Buttons show that they are working by themselves. Open menus, tabs and dialogs stay as they were when the page updates.

**Accessible.** Works with only a keyboard and with a screen reader. Every page of the gallery is checked automatically in light and dark, at desktop and phone width.

**Right to left.** Arabic, Hebrew, Persian and Urdu turn the whole layout around.

**Easy to override.** All of Duo's CSS is in a cascade layer, so your own CSS always wins, without `!important`.

**Small.** About 90 KB of CSS and JavaScript, or 19 KB as it is sent, plus fonts. The calendar, the select and what only tables, forms or actions need are only loaded by pages that use them.

## What isn't there yet

| | Comes in |
|---|---|
| File uploads, rows that people add, rich text editor | Phase 7 |
| Tables of related records on a page, a search through everything | Phase 8 |
| Signing in with a second step, tenants | Phase 9 |
| Import and export, charts, plugins | Phases 8 to 11 |

The [roadmap](../ROADMAP.md) has the details, and the [parity list](FILAMENT-PARITY.md) goes through Filament feature by feature.

Until then you can put the records that belong to another in [a resource of their own inside it](resources/nested.md).

## Does it suit you?

**Use it now if** you need a panel for lists, forms and buttons, you build custom Laravel screens and want them to look finished without designing them, or you like the design. Expect names to change before 1.0, and pin the version.

**Use [Filament](https://filamentphp.com) if** you need file uploads, exports, tenants or plugins this month. It is mature and does far more today.

## What will be different from Filament

These are the reasons Duo exists. They are proven in [prototypes](PROTOTYPE-FINDINGS.md), and arrive with the phases above.

- **Take over any screen.** One command turns a generated screen into your own Blade file, while the engine keeps handling search, filters and permissions. This works today.
- **Phone first.** Tables turn into lists and forms into full-screen dialogs without extra work. This works today.
- **No build step**, also with a custom theme.
- **More included.** Roles, activity log, recycle bin, settings and others are part of the free package.

## What it costs

Nothing. Duo is MIT licensed: use it in commercial and client projects. The fonts and icons are free too, under [their own licences](../THIRD_PARTY_NOTICES.md).
