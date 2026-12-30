# Duo documentation

Duo is an admin framework for Laravel, in the making. Today it gives you a **panel** with a menu, a dashboard and everything for signing in. In it are **resources**: a list, and pages to add and change a record, from one class. Tables, forms, buttons, dialogs and notifications that you describe in PHP work anywhere in your app, and so do more than 60 ready-made parts.

**Start here**

1. [What Duo offers](what-duo-offers.md): what works today, what is coming, and whether it suits you
2. [Installation](installation.md): from an empty Laravel app to a dashboard you can sign in to
3. [Your first resource](resources/resources.md): a list of your clients, and pages to add and change them, with one command
4. [Your first screen](first-screen.md): build a screen that is entirely your own, step by step

**Panels**

- [Panels](panels/panels.md): address, look, your own CSS and JavaScript, error pages
- [Pages, dashboards and widgets](panels/pages.md)
- [Navigation](panels/navigation.md): the menu, the account menu, breadcrumbs
- [Users and signing in](panels/users.md): who may enter, registration, passwords, profile
- [Commands and going live](panels/deploying.md)

**Resources**

- [Your first resource](resources/resources.md): one class for a list and the pages of a record, and who may do what
- [The pages](resources/pages.md): what happens when someone saves, and pages of your own
- [Inside each other, and pages beside a record](resources/nested.md): the clients of one doctor, previous and next
- [A screen as your own Blade file](resources/own-view.md)

**Tables in PHP**

- [Your first table](tables/tables.md): search, sort and go through records, in a panel or without one
- [Columns](tables/columns.md): text, dates, money, pictures, and cells that can be changed
- [Filters and tabs](tables/filters.md)
- [Buttons, selecting many and moving records](tables/actions.md)
- [Groups and totals](tables/groups.md)
- [Your own columns and views, and very long tables](tables/custom.md)

**Forms in PHP**

- [Your first form](forms/forms.md): fill, check and save a record, in a panel or without one
- [Fields](forms/fields.md): text, choices, dates, other tables
- [Layouts](forms/layouts.md): columns, sections, tabs, steps
- [Fields that react to each other](forms/reacting.md)
- [Checking what people type](forms/validation.md)
- [A field of your own](forms/custom-fields.md)

**Actions and notifications**

- [Actions](actions/actions.md): buttons, who may use them and what they do
- [Their dialogs](actions/dialogs.md): asking first, filling something in, dialogs from dialogs
- [Create, edit, delete and others](actions/built-in.md), with undo
- [Notifications](notifications/notifications.md): messages, and a bell with what someone missed

**Guides**

- [Theming](theming.md): your colour, dark mode, fonts, your own CSS, Tailwind
- [Livewire and JavaScript](livewire.md): forms, dialogs opened from PHP, messages, loading states
- [Testing your panel](testing.md): fill in, search and press, in Pest or PHPUnit
- [Icons](icons.md): the 200 that are included, adding more, your own
- [Phones, accessibility and languages](accessibility.md): what you get for free, and what is up to you
- [When something goes wrong](troubleshooting.md)

**Components**

| Page | Has |
|---|---|
| [Layout](components/layout.md) | App shell, navigation, account menu, logo, pages, cards, sections, focus and sign-in screens |
| [Buttons](components/buttons.md) | Button, icon button, floating button, link, group |
| [Status](components/status.md) | Chip, badge, avatar, date badge, meter, callout, banner, loading, empty state |
| [Form components](components/forms.md) | Text, select, dates, checkboxes, radios, switches, chips, slider, search |
| [Lists and tables](components/lists.md) | List, table, details, figures, tabs, steps, accordion, pages, breadcrumbs |
| [Dialogs and menus](components/dialogs.md) | Dialog, side sheet, bottom sheet, menu, tooltip, messages |

**About the project**

- [Roadmap](../ROADMAP.md)
- [Compared with Filament, feature by feature](FILAMENT-PARITY.md)
- [Why it is built this way](decisions/README.md)
- [Contributing](../CONTRIBUTING.md)

The test suite checks every example in these pages, and fails if a component, a field, an action, a column, a filter, or a setting of one of them or of a panel isn't described here.
