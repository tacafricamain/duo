# Duo roadmap

Written 23 December 2026. Duo is an open source admin framework for Laravel.

**The goal.** A developer with a fresh Laravel app runs a few commands and has a working, good-looking admin panel, the way they do with Filament. The panel uses our own Material 3 design, works properly on a phone, and can be taken over screen by screen with plain Blade without losing the engine underneath.

**The test that decides whether we got there:**

```bash
laravel new acme && cd acme
composer require VENDOR/duo
php artisan duo:install
php artisan make:duo-user
php artisan make:duo-resource Client --generate
php artisan serve
```

Open `/admin`, sign in, and create, search, edit and delete a client, on a laptop and on a phone. No Node, no Tailwind setup, no CSS build. From Phase 6 onwards CI runs exactly this on every pull request. It is called **the quick-start test** in the rest of this document.

The companion file [docs/FILAMENT-PARITY.md](docs/FILAMENT-PARITY.md) lists every Filament 5 feature, what Duo calls it, and the phase that delivers it.

## Contents

1. [What Duo is, and what it isn't](#1-what-duo-is-and-what-it-isnt)
2. [Phases at a glance](#2-phases-at-a-glance)
3. [Technical decisions](#3-technical-decisions)
4. [Architecture](#4-architecture)
5. [The signature design](#5-the-signature-design)
6. [What the code will look like](#6-what-the-code-will-look-like)
7. [The phases in detail](#7-the-phases-in-detail)
8. [Definition of done](#8-definition-of-done)
9. [Releases and support](#9-releases-and-support)
10. [Risks](#10-risks)
11. [What to cut first](#11-what-to-cut-first)
12. [Decisions](#12-decisions)

---

## 1. What Duo is, and what it isn't

Filament is the default choice for Laravel admin panels, and it is good. Another panel with different colours gives nobody a reason to switch. Duo needs reasons of its own, and there are four.

**1. Every screen can be written two ways.** This is what "Duo" stands for. Declare a screen in PHP and get the default UI, or write the screen in your own Blade and keep the engine: queries, filters, authorization, tenant scoping, validation and actions. One command moves a screen from the first way to the second.

This comes from production experience. On real client panels, restyling a panel framework through CSS overrides stopped scaling. Those screens ended up as hand-written Blade, and authorization and scoping had to be re-applied by hand on each one. Duo makes that path official and safe.

**2. Phones come first.** Tables become lists on small screens, dialogs go full-screen, navigation gets a bottom bar, and the panel can be installed as an app.

**3. The things every real panel needs are included.** Roles and permissions, action log, recycle bin, impersonation, settings, web push, passkeys and a schedule grid ship with Duo, switched off until you add them.

**4. It runs on ordinary hosting.** Everything works on shared cPanel hosting with a database queue and one cron line. Redis, websockets and Node are optional.

### Not in scope before 1.0

- A React, Vue or Inertia version.
- Running Filament plugins unchanged. We offer a converter for app code instead (Phase 11).
- A public website or page builder.
- SQL Server support.
- Any paid feature inside this repository.

---

## 2. Phases at a glance

| Phase | What exists at the end | Size | Release |
|---|---|---|---|
| [0. Foundations](#phase-0-foundations) | Name settled, repo and CI running, riskiest ideas proven in a prototype | S | none |
| [1. Design system](#phase-1-design-system) | Every UI component as Blade, with a live gallery, light and dark | L | `0.0.x` previews |
| [2. Panel shell and sign-in](#phase-2-panel-shell-and-sign-in) | Install, sign in, see a dashboard with navigation | L | `0.0.x` previews |
| [3. Schemas and core forms](#phase-3-schemas-and-core-forms) | Layouts, state, validation and the everyday fields | XL | |
| [4. Actions, dialogs, notifications](#phase-4-actions-dialogs-and-notifications) | Buttons that open dialogs, run code and report back | L | |
| [5. Tables and lists](#phase-5-tables-and-lists) | Search, sort, filter, paginate, bulk actions, phone lists | XL | |
| [6. Resources and generators](#phase-6-resources-and-generators) | **The quick-start test passes** | L | **`0.1` alpha** |
| [7. Advanced fields](#phase-7-advanced-fields) | Repeater, builder, rich editor, uploads and the rest | XL | `0.2` |
| [8. Data features](#phase-8-data-features) | Relations, detail pages, widgets, import and export, search | XL | `0.3` |
| [9. Tenancy and account security](#phase-9-tenancy-and-account-security) | Multi-tenant panels, two-factor, strict authorization | L | `0.4` |
| [10. Duo extras](#phase-10-duo-extras) | Permissions, action log, recycle bin, app install and more | XL | **`0.5` beta** |
| [11. Ecosystem](#phase-11-ecosystem) | Plugin API, docs site, Filament converter, starter kit | L | `0.9` |
| [12. Hardening](#phase-12-hardening-and-10) | Speed, accessibility, security review, API freeze | L | **`1.0`** |
| [13. After 1.0](#phase-13-after-10) | Ideas that wait | | `1.x` |

**About the sizes.** They are relative, not calendar time. For scale, Filament 5.7's PHP source is about 135,000 lines: forms 29,800, panels 27,500, tables 21,600, actions 16,700, schemas 14,800, support 12,400, and the rest about 12,600. Duo will be smaller, but this is a large project and the order below is chosen so that something useful exists early.

**What can run in parallel.** Phases 0 to 6 are a chain. After Phase 6, Phases 7, 8 and 9 are independent of each other. Most of Phase 10 needs only Phase 6, except the parts that touch tenancy.

---

## 3. Technical decisions

| Topic | Decision | Why |
|---|---|---|
| Approach | Our own engine. Not a Filament theme, plugin or fork | A theme can't give us screens you can write by hand, and it depends on Filament's markup. A fork means maintaining 135,000 lines designed around another UI |
| Relationship to Filament | Familiar API shape (`Resource`, `form()`, `table()`, `->searchable()`), original code and docs | Developers already know the pattern, and it makes conversion practical. Filament is MIT, so if a piece is ever reused, its licence notice stays with it |
| PHP | 8.3 and up | Laravel 13's minimum, and available on common shared hosts |
| Laravel | 13 and up; add 14 when it is released | Laravel 12 stops getting security fixes on 24 February 2027, before 1.0 can ship |
| Frontend engine | Livewire 4 with the Alpine it bundles | Islands, `wire:sort`, async actions and a CSP-safe build are what we need for fast tables. No second framework |
| CSS | Our own stylesheet, prefixed `duo-`, in a CSS cascade layer, shipped compiled | Works in any app with no build. Being in a layer, the app's own CSS always wins |
| Tailwind | Optional. A small bridge file maps our tokens to Tailwind 4 utilities | Developers who use Tailwind get `bg-duo-surface`; nobody is forced to |
| JavaScript | TypeScript source, shipped compiled, one lazy file per heavy component, no CDN | A page without a rich editor never downloads one |
| Icons | Google Material Symbols (Apache 2.0), plus any Blade Icons set | It is the signature look |
| Font | Google Sans, self-hosted (SIL Open Font License since December 2025) | Same reason. Replaceable with one setting |
| Databases | MySQL 8.0+, MariaDB 10.6+, PostgreSQL 15+, SQLite | The oldest of each is tested in CI |
| Package layout | **One** Composer package with strict internal modules | Splitting into ten packages means ten repos, a split pipeline and version juggling before there are users. The boundaries are enforced by tests, so splitting later stays possible |
| Extras | In the same package, off by default, enabled with `php artisan duo:add` | Heavy libraries (web push, WebAuthn) are installed only when the extra is added |
| Tests | Pest 4 on PHP 8.3 and Pest 5 on 8.4+ (Pest 5 needs 8.4), Testbench, Playwright, axe | |
| Code quality | `strict_types`, Pint, Larastan level 8 or higher | |
| Licence | MIT | Same as Laravel and Filament |

---

## 4. Architecture

### Modules

```text
src/
  Support/         closures with injection, colours, icons, assets, enums, config
  Ui/              Blade components (usable without anything else)
  Schemas/         component tree, state, layouts, conditions
  Forms/           fields, validation, relationship saving
  Actions/         buttons, dialogs, lifecycle, built-in CRUD actions
  Tables/          columns, filters, query pipeline, bulk selection
  Infolists/       read-only entries
  Notifications/   snackbars, database, broadcast
  Widgets/         stats, charts, tables
  Panels/          routing, navigation, auth pages, resources, tenancy
  Extras/          permissions, action log, recycle bin, app install, ...
resources/         css, ts, views, icons, lang, stubs
dist/              compiled css and js, committed on release tags
workbench/         demo app used for development, the gallery and browser tests
tests/  docs/
```

Dependencies point one way only, and an architecture test fails the build if that is broken:

```text
Support ← Ui ← Schemas ← Notifications ← Actions ← Forms, Infolists, Tables, Widgets ← Panels ← Extras
```

The four in the middle don't use each other, with two exceptions: `Tables` uses `Forms`, because filters and editable columns are fields, and `Widgets` uses `Tables` and `Forms`. [Why](docs/decisions/0001-modules.md).

A dialog can hold a form without `Actions` knowing about `Forms`, because a dialog holds a schema and every field is a schema component.

`Forms`, `Tables` and `Actions` must work in any Livewire component without a panel, as they do in Filament.

### The rule that makes "two ways" possible

Every builder compiles to a plain, read-only **view model** before anything is drawn.

```text
PHP definition → engine (query, authorize, validate) → view model → default Blade view
                                                                  ↘ your Blade view
```

- `TableView` holds columns, rows, filters, pagination and the actions *this user* may run on *each row*.
- `SchemaView` holds fields with their labels, rules, state paths and errors.
- The default UI gets no private information. If our own view needs something, it goes on the view model, so a hand-written view can do everything ours does.
- Hidden or unauthorized things never reach the view model, so a custom view can't leak them by accident.
- Actions are authorized again when they run, whatever the view showed.

There are three depths of customisation, each opted into only when needed:

| Level | You change | How |
|---|---|---|
| 1. Tokens | Colour, font, shape, density, shadows | Panel config or CSS variables |
| 2. Slots | One cell, row, header or empty state | `->view()`, a render hook, or a named slot |
| 3. Eject | The whole screen | `php artisan duo:eject ClientResource table` writes a Blade file you own |

### Speed rules

Set from the start, because they are hard to add later:

1. Table cells are built as strings in PHP. No Blade component per cell. Filament moved to this approach too.
2. The table body, the filters and each open dialog are separate Livewire islands. Typing in a filter doesn't redraw the page.
3. Records are never stored in component state, only their keys.
4. Listing pages run a fixed number of queries whatever the row count. A test asserts it.
5. Heavy scripts load when their component appears on screen.
6. Core CSS stays under 100 KB uncompressed. Our production design stylesheet compiles to 65 KB, against 613 KB for the Filament stylesheet in the same app.

### Security rules

1. Policies are enforced strictly by default: a missing policy method is an error in development and a refusal in production.
2. Server-managed properties are locked, so the browser can't change a record id or tenant id.
3. A record is always loaded through the resource's scoped query, never by bare id.
4. All output is escaped. HTML is allowed only through a sanitizer.
5. Uploaded images are decoded and re-encoded. Types are checked by content, not by extension.
6. Sign-in, reset and one-time-code routes are rate limited.
7. The panel works under a strict Content Security Policy.

---

## 5. The signature design

The look has been refined across several production panels (a clinic records system, a school platform and a transport portal). Duo extracts the shared part into one system.

### Foundations

| Token group | Light | Dark |
|---|---|---|
| App background | `#f8fafd` | `#1b1b1b` |
| Content sheet, cards | `#ffffff` | `#131314` |
| Hover fills, table headers | `#f0f4f9` | `#1e1f20` |
| Menus, popovers | `#e9eef6` | `#282a2c` |
| Primary | `#0b57d0` | `#a8c7fa` |
| Active navigation pill, tonal buttons | `#c2e7ff` | `#004a77` |
| Main text / secondary text | `#1f1f1f` / `#444746` | `#e3e3e3` / `#c4c7c5` |
| Hairlines | `#c4c7c5` | `#444746` |
| Error / success / warning text | `#b3261e` / `#146c2e` / `#7a5900` | `#f2b8b5` / `#6dd58c` / `#ffdf99` |

- **Shape:** 4, 8, 12, 16 and 28 px, and full pill.
- **Motion:** `cubic-bezier(0.2, 0, 0, 1)`, 150 ms for controls and 300 ms for sheets, off when the user asks for reduced motion.
- **Type:** Google Sans, 14 px body, large titles in regular weight rather than bold.
- **One brand input.** A single seed colour generates the whole palette, light and dark. It is calculated in PHP, not with CSS `color-mix()`, so contrast can be checked and corrected ([why](docs/PROTOTYPE-FINDINGS.md#012-colours-from-one-seed)). The default seed reproduces the values above exactly, and a test checks that.

### Rules that make it recognisable

These are requirements. Each one that can be seen becomes a visual test in Phase 1; behaviour, such as rule 14, is tested in the phase that builds it.

1. The top bar and navigation share the app background, with no border or shadow between them. Content sits on a white sheet with a 28 px top-left corner.
2. The active navigation item is a full pill. Section names are in sentence case.
3. Tables, lists and grids have no frame, only hairlines between rows. Cards may have an outline.
4. Text fields are never grey. They have a light tint of the brand colour on a white surface, 8 px top corners, and an underline that turns 2 px and brand-coloured on focus.
5. Labels sit above fields in sentence case, with helper text in small secondary text.
6. Dialogs are white with 28 px corners, a large regular-weight title, no line under it, and actions at the bottom right: a text "Cancel" and a filled pill that names the action ("Save client", not "Submit").
7. Buttons are pills: filled, tonal, outlined, text and danger. One filled button per view.
8. Few options are shown as chips or segmented buttons, not a dropdown.
9. Tabs are underlined, with a 3 px rounded indicator.
10. Notifications open as a side sheet from the right, grouped by day.
11. Only Material Symbols. No emoji, no mixed icon sets.
12. Long editing screens use a full-screen "focus" layout with Close, the title and Save in a sticky bar.
13. Every empty list has an illustration, one line of text and the next thing to do.
14. No control is decorative. If "Keep me signed in" is shown, it works.
15. Raised surfaces use a hairline outline by default. Soft shadows are a setting.

### Phone behaviour

| Element | Below 64 rem wide | Below 40 rem wide |
|---|---|---|
| Navigation | Drawer over the page | Bottom bar with up to five items; the rest in the drawer |
| Tables | Table that scrolls inside itself | List rows: avatar, main line, second line, chip |
| Dialogs | Centred | Full screen, sticky actions |
| Filters | Side sheet | Bottom sheet with a result count |
| Create button | In the header | Floating button above the bottom bar |
| Touch targets | 48 px | 48 px |

The page itself never scrolls sideways, and that is tested at 320 px.

### What we don't use

No Google logo, product names, banner art or illustrations. Material Symbols and Google Sans are openly licensed; the brand isn't. All illustrations are our own.

---

## 6. What the code will look like

Written before the engine, on purpose: these examples are the specification for the public API. `Duo\` is the namespace whatever the product is finally called.

### A panel

```php
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('Acme Clinic')
            ->seed('#0b57d0')
            ->discoverResources()
            ->discoverPages()
            ->discoverWidgets()
            ->bottomBar([Dashboard::class, ClientResource::class]);
    }
}
```

### A resource

```php
class ClientResource extends Resource
{
    protected static string $model = Client::class;

    protected static Symbol $icon = Symbol::Group;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Contact')->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('phone')->tel()->required(),
                Select::make('doctor_id')->relationship('doctor', 'name')->searchable(),
                ToggleButtons::make('status')->options(ClientStatus::class),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->primary()->avatar('photo_url')->searchable()->sortable(),
                TextColumn::make('phone')->secondary()->searchable(),
                TextColumn::make('status')->chip(),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('status')->options(ClientStatus::class)])
            ->rowActions([EditAction::make(), DeleteAction::make()])
            ->bulkActions([DeleteBulkAction::make()]);
    }
}
```

`primary()` and `secondary()` tell Duo how to draw the row as a list on a phone. If they're left out, Duo picks the first two text columns.

### The same screen, written by hand

After `php artisan duo:eject Client table`, a file with this in it is in your app, and in use:

```blade
<section id="{{ $table->id }}" wire:key="{{ $table->id }}" class="duo-stack">
    <x-duo::search :label="$table->placeholder()" wire:model.live.debounce.300ms="{{ $table->path('search') }}" />

    <div class="duo-grid">
        @foreach ($table->rows() as $row)
            <x-duo::card wire:key="{{ $row->key }}">
                <h2><a class="duo-link" href="{{ $row->url() }}" wire:navigate>{{ $row->cell('name') }}</a></h2>
                <x-duo::details>
                    <x-duo::detail label="Phone">{{ $row->cell('phone') }}</x-duo::detail>
                </x-duo::details>
                <div class="duo-row">{{ $row->actions() }}</div>
            </x-duo::card>
        @endforeach
    </div>

    {{ $table->pagination() }}
</section>
```

Search, filters, policies, tenant scoping and dialogs still come from `ClientResource`. `cell()` returns only what this user may see; a table can hand over whole records with `exposeRecords()`. [More](docs/resources/own-view.md)

### Commands

| Command | What it does |
|---|---|
| `duo:install` | Creates the panel provider, publishes assets, says how to create a user |
| `duo:doctor` | Checks assets, panels, users, passwords and email, and says how to fix each. Storage link, queue and cron join with the parts that need them |
| `duo:add {extra}` | Installs an extra: its packages, migration and panel registration |
| `duo:eject {class} {part}` | Copies a screen's Blade into the app |
| `duo:convert` | Converts Filament resources to Duo (Phase 11) |
| `duo:optimize` | Caches discovered classes and icons for production |
| `make:duo-panel`, `-user`, `-resource`, `-page`, `-widget`, `-relation-manager`, `-cluster`, `-form`, `-table`, `-field`, `-column`, `-entry`, `-exporter`, `-importer`, `-theme` | Generators |

---

## 7. The phases in detail

Task numbers are stable, so issues and pull requests can refer to them.

### Phase 0: Foundations

**Goal:** settle what is expensive to change later, and prove the risky ideas before building on them.

**Decide**
- [ ] 0.1 The name is **Duo** ([decision 1](#12-decisions)). The code is on GitHub. Still to do before it goes on Packagist: register the Composer vendor, GitHub organisation and domain. Until then the package is called `duo/duo` and installs straight from GitHub.
- [x] 0.2 The design code may be open sourced ([decision 3](#12-decisions)). No client branding, data, copy or artwork comes along.
- [x] 0.3 Add the MIT licence, and a third-party notices file covering Material Symbols and Google Sans.

**Set up**
- [x] 0.4 Create the repository with the module layout from section 4 and a Testbench workbench app.
- [x] 0.5 CI: Pint, Larastan and tests on PHP 8.3, 8.4 and 8.5 with Laravel 13, against MySQL, MariaDB, PostgreSQL and SQLite. Browser tests run in CI so contributors don't need a powerful machine.
- [x] 0.6 Architecture tests that enforce module direction.
- [x] 0.7 Asset build: TypeScript and CSS to `dist/`, and a CI check that `dist/` matches the source on release tags.
- [x] 0.8 `README`, `CONTRIBUTING`, `CODE_OF_CONDUCT`, `SECURITY`, issue templates that require a reproduction, and a short decision-record folder.

**Prove** (throwaway code)
- [x] 0.9 One table drawn twice from the same view model: default view and hand-written view.
- [x] 0.10 A table with islands: filter, sort, and open an edit dialog. Measure server time, response size and query count against the same table in Filament. These numbers become the budgets for Phase 5.
- [x] 0.11 A dialog opened from inside a dialog, with a form in each. This is the hardest part of the actions engine.
- [x] 0.12 Seed-colour generation reproducing the table in section 5.

All four worked. Results, measurements and what changed: [docs/PROTOTYPE-FINDINGS.md](docs/PROTOTYPE-FINDINGS.md).

**Done when:** the name is settled, CI is green on an empty package, and a short write-up says what the four prototypes showed. If 0.9 or 0.10 fails, revisit section 4 before going on.

### Phase 1: Design system

**Goal:** the whole look as Blade components that work in any Laravel app, even without the rest of Duo.

**Foundations**
- [x] 1.1 Token file: colour, shape, type, spacing, elevation, motion and layering. Light, dark and forced-colours modes.
- [x] 1.2 Seed-colour generation in PHP (OKLCH). Darkens a seed that can't reach WCAG AA and says so.
- [x] 1.3 Self-hosted Google Sans subsets with a metric-matched fallback. Check that `₦`, `€` and the dotted letters `ẹ ọ ṣ` render correctly.
- [x] 1.4 Icon system: a bundled core set, a `Symbol` enum for autocompletion, a command to add more, and support for Blade Icons sets.
- [x] 1.5 Tailwind 4 bridge file.

**Actions and status**
- [x] 1.6 Button (filled, tonal, outlined, text, danger; sizes; loading state), icon button, floating button, link, button group.
- [x] 1.7 Chip (filter, input, status tones), badge, avatar (image or initials), date badge, meter.
- [x] 1.8 Callout, page banner, snackbar, skeleton, loading indicator, empty state with our own illustrations.

**Form controls**
- [x] 1.9 Field wrapper, text input with prefix, suffix and inline actions, textarea, native select, checkbox, radio, switch, segmented buttons, slider, pill search.
- [x] 1.10 Custom select: search, multiple, keyboard support, large lists.
- [x] 1.11 Date and time picker of our own: calendar on wide screens, bottom sheet on phones.

**Containers**
- [x] 1.12 Card, section, fieldset, list and list row, table, detail list, tabs, stepper, accordion, pagination, breadcrumbs.
- [x] 1.13 Dialog on native `<dialog>`, full-screen dialog, side sheet, bottom sheet, dropdown menu, tooltip. Focus is trapped and returned.

**App shell**
- [x] 1.14 Top bar, navigation drawer, collapsed rail, bottom bar, apps launcher, account menu, content sheet, focus layout, sign-in layout, skip link.

**Proof**
- [x] 1.15 Gallery in the workbench: every component, state, size and theme on one site. It becomes the docs' component pages later.
- [x] 1.16 Screenshot tests at 320, 768 and 1440 px, light and dark, for every gallery page. Pull requests are compared with `main`, so no pictures are kept in the repository.
- [x] 1.17 Accessibility tests (axe and keyboard) for every component.
- [x] 1.18 Right-to-left layout through logical CSS properties.

**Done when:** three existing production screens (a list, a profile and a dialog form) can be rebuilt from these components without extra CSS, and every visible design rule has a passing test.

### Phase 2: Panel shell and sign-in

**Goal:** `duo:install` gives you a place to sign in to.

**Panel**
- [x] 2.1 `Panel` object and `PanelProvider`. Several panels per app, each with its own path, domain, guard and middleware.
- [x] 2.2 Class discovery for pages, widgets and clusters, with a production cache. Resources join in 6.1, when they exist.
- [x] 2.3 Routing with predictable names, safe with `route:cache` and Octane.
- [x] 2.4 Navigation: groups, icons, order, badges, parent items, conditions, top navigation, custom builder.
- [x] 2.5 Shell wired to Phase 1 components. Drawer state is remembered without a flash on load.
- [x] 2.6 Page navigation without full reloads (`wire:navigate`), opt-out per link.
- [x] 2.7 Theme switch: light, dark, system.
- [x] 2.8 Branding: name, logo for light and dark, favicon, seed colour, font, density.
- [x] 2.9 Asset registration for scripts and styles, and render hooks at named places in the shell.

**Accounts**
- [x] 2.10 Sign in, sign out, "keep me signed in", rate limits, no account enumeration.
- [x] 2.11 Registration, password reset, email verification, email change with notice to the old address. Each can be switched on and replaced.
- [x] 2.12 Profile page. The user menu can be extended.
- [x] 2.13 `canAccessPanel()` contract. In production, access is refused until the app implements it.

**Pages**
- [x] 2.14 Custom pages with title, breadcrumbs, header actions, authorization and width. Pages can be a class with a view.
- [x] 2.15 Dashboard page with a responsive widget grid.
- [x] 2.16 Clusters and sub-navigation at the start, end or top.
- [x] 2.17 Error pages in the panel's design: 403, 404, 419, 500 and offline.

**Commands**
- [x] 2.18 `duo:install`, `make:duo-panel`, `make:duo-user`, `make:duo-page`, `make:duo-cluster`, `make:duo-widget`, `duo:doctor`.

**Done when:** on a fresh app, three commands lead to a signed-in dashboard on a phone and a laptop, with no Node installed.

### Phase 3: Schemas and core forms

**Goal:** describe a form in PHP and have it validate, react and save.

**Schema engine**
- [x] 3.1 Component tree with state paths, keys and parent and child access.
- [x] 3.2 Closures everywhere, with named injection: `$get`, `$set`, `$record`, `$state`, `$operation`, `$component`, plus anything from the container.
- [x] 3.3 State lifecycle: default, fill, cast, update, validate, save. Hooks at each step.
- [x] 3.4 Conditions: visible, hidden, disabled, required, read-only, evaluated on the server.
- [x] 3.5 The same conditions in the browser for simple cases, so showing a field needs no request.
- [x] 3.6 Live fields: on change, on blur, debounced. Only the affected part is redrawn.
- [x] 3.7 View model: `SchemaView` for the form and `FieldView` for each field, so a hand-written view gets only what this user may see.

**Layouts**
- [x] 3.8 Grid with responsive columns, group, flex, section (collapsible, with an icon, and buttons at the end of its title), fieldset, fused group.
- [x] 3.9 Tabs with badges and URL persistence. Tabs that contain errors are marked.
- [x] 3.10 Wizard with per-step validation and a summary step.
- [x] 3.11 Text, icon, image, HTML, list, callout, empty state, and custom Blade or Livewire components.

**Fields**
- [x] 3.12 Text input: email, number, password with reveal, telephone, URL, masks, prefix and suffix, copy, datalist, buttons inside the field.
- [x] 3.13 Textarea with autosize and a character count.
- [x] 3.14 Select: search, multiple, option groups, async options, enums.
- [x] 3.15 Checkbox, switch, checkbox list with search and select all, radio with descriptions, toggle buttons.
- [x] 3.16 Date, time and date-time, with time zone and locale handling.
- [x] 3.17 Hidden field, custom field API, `make:duo-field`.

**Validation and saving**
- [x] 3.18 Every Laravel rule as a method, plus custom rules and messages. Messages use the field's label.
- [x] 3.19 Unique and exists rules that respect the current record and, when asked, the model's global scopes. Tenants will use those in Phase 9.
- [x] 3.20 On failure, focus moves to the first error, including inside closed tabs and sections.
- [x] 3.21 Relationship saving: belongs to, many to many with pivot data, has one, polymorphic.
- [x] 3.22 Warning before leaving with unsaved changes.
- [x] 3.23 Forms usable in any Livewire component, without a panel.

**Done when:** a 20-field form with tabs, conditions and relations saves correctly in a plain Livewire component, and typing in one live field doesn't redraw the others.

### Phase 4: Actions, dialogs and notifications

**Goal:** one `Action` object for every button in the system.

**Engine**
- [x] 4.1 Action with label, icon, colour, size, badge, tooltip, keyboard shortcut and URL or closure.
- [x] 4.2 Drawn as button, icon button, link, chip or menu item. Action groups as a dropdown or button group.
- [x] 4.3 Dialogs: confirmation, form, wizard, read-only content, custom view. As centred dialog, side sheet or full screen.
- [x] 4.4 Dialogs opened from dialogs, with access to the parent's data. Browser tests for focus, Escape and double clicks. The page darkens once, however many are open.
- [x] 4.5 Lifecycle: before and after each step, halt, cancel, transactions, success and failure handling, redirects.
- [x] 4.6 Authorization through policies, checked when drawn and again when run. A refused action can be hidden or shown disabled with a reason.
- [x] 4.7 Rate limiting per action.
- [x] 4.8 Actions usable in pages, form fields, sections, notifications and any Livewire component. Those in tables and infolists come with Phase 5.
- [x] 4.9 Optimistic mode for simple changes: the screen updates at once and reverts with a message if the server refuses.
- [x] 4.10 Deep links that open a page with a given action's dialog already open.

**Built-in actions**
- [x] 4.11 Create (with "create another"), edit, view, delete, restore, permanently delete, replicate.
- [x] 4.12 Undo in the snackbar after a soft delete.
- [x] 4.16 Create and edit a select option in a dialog, from inside a form.

**Notifications**
- [x] 4.13 Snackbars with status, actions, duration and stacking. They survive redirects, show above open dialogs and can be sent from JavaScript.
- [x] 4.14 Database notifications in the side sheet: grouped by day, unread count, mark as read, clear.
- [x] 4.15 Polling that pauses when the tab is hidden. Broadcasting with Echo is optional.

**Done when:** the built-in actions work on a page, and a dialog three levels deep keeps its state, focus and validation correct.

### Phase 5: Tables and lists

**Goal:** the best part of the product. Fast on a laptop, natural on a phone.

**Query pipeline**
- [x] 5.1 Table built from an Eloquent query, a relationship, or an array or API source.
- [x] 5.2 Search: global and per column, across relations, split terms, and case-insensitive on all databases.
- [x] 5.3 Sorting, including by relation and by custom query. Default sort with a stable tie-breaker.
- [x] 5.4 Pagination: numbered, simple and cursor. Page sizes are limited on the server.
- [x] 5.5 Automatic eager loading for the columns shown.
- [x] 5.6 Search, sort, filters and page kept in the URL, and optionally in the session.
- [x] 5.7 `TableView` view model. Rows give cells, not records, unless the table opts in. Hidden columns can't be searched or sorted. Tables and actions carry their model type for static analysis.

**Columns**
- [x] 5.8 Text column: dates, money, numbers, "2 days ago", lists, limits, prefix and suffix, description, copy, chip.
- [x] 5.9 Icon, image (stacked, round), colour, tags and custom view columns.
- [x] 5.10 Editable columns: text, select, switch, checkbox, with validation and policy checks.
- [x] 5.11 Column groups, alignment, width, wrapping, tooltips, links.
- [x] 5.12 Column manager: show, hide and reorder, saved per user.

**Filters**
- [x] 5.13 Select, yes/no/any, trashed, date range and custom form filters.
- [x] 5.14 Active filters shown as removable chips.
- [x] 5.15 Filter placement: menu, side sheet, above the table. Apply at once or on a button.

**Rows and actions**
- [x] 5.16 Row, header, toolbar and bulk actions. Whole-row click.
- [x] 5.17 Bulk selection: page, all matching, shift-click range. "All matching" runs as a query, in chunks, authorized per record.
- [x] 5.18 Drag to reorder, with a keyboard alternative.
- [x] 5.19 Grouping with collapsible groups. Summaries: count, sum, average, range, custom.
- [x] 5.20 Empty states, skeletons, deferred loading, polling, striping, read-only mode.

**Phone and layout**
- [x] 5.21 Automatic list view below 40 rem, using `primary()`, `secondary()`, avatar and chip.
- [x] 5.22 Card grid layout, and split, stack and panel layouts.
- [x] 5.23 Selection by long press. The selection bar replaces the top bar.
- [x] 5.24 Tables usable in any Livewire component.

**Speed**
- [x] 5.25 Benchmarks in CI against the [budgets from 0.10](docs/PROTOTYPE-FINDINGS.md#budgets-for-phase-5): 50 rows by 10 columns, and paging through a seeded million-row table.

**Done when:** the benchmarks are within budget (at most 60% of Filament's time for the same table), the query count doesn't change between 10 and 100 rows, and every table feature can be used at 320 px wide.

**Result:** sizes, queries and the phone are as planned. Four of the six steps are within 60%. Opening the page and opening a dialog take about two thirds of Filament's time. [The numbers](docs/PROTOTYPE-FINDINGS.md#the-real-tables-after-phase-5).

### Phase 6: Resources and generators

**Goal:** the quick-start test passes, and we release an alpha.

- [x] 6.1 `Resource`: model, labels, icon, navigation, slug, scoped query, record title, policies.
- [x] 6.2 Pages: list, create, edit, view. Also a single-page "manage" version that uses dialogs only.
- [x] 6.3 Page lifecycle hooks, data changes before filling and saving, redirects, custom notifications, database transactions.
- [x] 6.4 Tabs above the list with their own queries and badges.
- [x] 6.5 Singular resources (one record, such as company settings), and nested resources under a parent.
- [x] 6.6 Custom resource pages and sub-navigation per record. Previous and next record.
- [x] 6.7 `make:duo-resource` with `--generate`: reads the database columns, casts, enums and relations, and writes sensible fields, columns and filters. Options for simple, view page, soft deletes and separate form and table classes.
- [x] 6.8 The generator also writes a policy if there is none, and a test file.
- [x] 6.9 `duo:eject` for list, form and view screens.
- [x] 6.10 Test helpers for pages, forms, tables, actions and notifications.
- [x] 6.11 The quick-start test in CI, run in a real browser at phone and laptop size.
- [x] 6.12 Docs: installation, first resource, forms, tables, actions, ejecting a screen.

**Done when:** the quick-start test is green on all supported PHP versions and databases, someone who has never seen Duo completes it from the docs alone, and a real internal panel runs on it. **Release `0.1` alpha.**

**Result:** built. The quick-start test is a [script](scripts/quick-start.mjs) that makes a new Laravel app, follows the documentation and uses the panel in a browser. CI runs it with each PHP version and each database once. Two things from the list above need people, and are still open: someone who has never seen Duo, and a real panel. The alpha waits for those.

### Phase 7: Advanced fields

**Goal:** the fields that take the most work, each loaded only when used.

- [ ] 7.1 Repeater: add, remove, clone, reorder, collapse, limits, table layout, simple mode, relationship saving with order.
- [ ] 7.2 Builder: block types with a searchable picker, previews and limits.
- [ ] 7.3 File upload: drag and drop, paste, progress, multiple, reorder, preview, open, download, private disks, direct-to-S3.
- [ ] 7.4 Image tools: crop, rotate, resize, avatar mode, camera on phones. Images are re-encoded on the server and location data is removed.
- [ ] 7.5 Rich editor on Tiptap: toolbar, floating toolbar, tables, links, images, columns, mentions, merge tags, custom blocks, plugins. Stored as HTML or JSON and always sanitized.
- [ ] 7.6 Rich content renderer for showing that content safely elsewhere.
- [ ] 7.7 Markdown editor with preview. Code editor on CodeMirror.
- [ ] 7.8 Tags, key and value, colour picker, slider, one-time code.
- [ ] 7.9 Polymorphic select, and choosing records from a table in a dialog.
- [ ] 7.10 Signature pad.
- [ ] 7.11 API for custom JavaScript fields, with lazy loading built in.

**Done when:** each field passes the definition of done, and a page without any of them downloads none of their scripts.

### Phase 8: Data features

**Goal:** everything around the record.

**Detail pages**
- [ ] 8.1 Entries: text, icon, image, colour, code, key and value, repeatable, custom.
- [ ] 8.2 Record header with avatar, title, chips and actions. Counters strip and detail list, as in our production profile pages.

**Relations**
- [ ] 8.3 Relation managers as tabs or sections, loaded when opened.
- [ ] 8.4 Attach, detach, associate and dissociate, single and bulk, with pivot fields.
- [ ] 8.5 Full pages for related records.

**Query builder**
- [ ] 8.6 Visual filter with "and" and "or" groups: text, number, date, select, yes/no and relation conditions.
- [ ] 8.7 Saved views: a user names a set of filters, columns and sorting, and can share it with the team.

**Widgets**
- [ ] 8.8 Stat cards with trend, small chart, link or dialog.
- [ ] 8.9 Charts: line, bar, pie, doughnut, radar, polar, bubble, scatter, with colours from the seed palette. Each has a table alternative for screen readers.
- [ ] 8.10 Table widgets and custom widgets. Dashboard filters, polling, lazy loading, column spans.
- [ ] 8.11 Several dashboards, and widgets on resource pages that react to the table's filters.

**Import and export**
- [ ] 8.12 Import CSV and XLSX: column matching, preview, validation, queued chunks, a file of failed rows, upsert, encoding choice. Check the spreadsheet library's open advisories first ([one is known](docs/PROTOTYPE-FINDINGS.md#also-found)).
- [ ] 8.13 Export CSV and XLSX: column choice, queued, notification with a private expiring link. Cells are protected against formula injection.
- [ ] 8.14 Both work on a database queue drained by cron.

**Search**
- [ ] 8.15 Global search and command palette with `Ctrl K`: records, pages and actions. Laravel Scout is supported.

**Done when:** a 100,000-row import and export completes on a database queue within a 128 MB memory limit, and relation managers pass the same tests as normal tables. **Release `0.3`.**

### Phase 9: Tenancy and account security

**Goal:** safe for software sold to many customers.

**Tenancy**
- [ ] 9.1 Tenant by path, subdomain or custom domain. Tenant switcher with search.
- [ ] 9.2 Automatic scoping on queries, relations, select options, unique rules, uploads, search, exports and queued jobs.
- [ ] 9.3 Creating a record sets its tenant. Changing tenant from the browser is impossible.
- [ ] 9.4 Tenant registration and profile pages. Branding and seed colour per tenant.
- [ ] 9.5 Billing hook: a contract that can block access or features. No payment provider is built in.
- [ ] 9.6 `assertTenantIsolation(ClientResource::class)`: one test line that tries to read, search, edit, export and bulk-change another tenant's records through every route.

**Account security**
- [ ] 9.7 Two-factor by authenticator app and by email, with recovery codes. Can be required per panel.
- [ ] 9.8 Passkeys: sign in with face, fingerprint or device PIN.
- [ ] 9.9 Password confirmation before sensitive actions.
- [ ] 9.10 List of active sessions, with sign-out of other devices.
- [ ] 9.11 Invitations by a one-time "set your password" link. A password is never emailed.
- [ ] 9.12 Events for sign-in, failure, reset and two-factor changes.

**Done when:** the isolation assertion passes for every resource in the demo app, and deliberately removing the scope makes it fail.

### Phase 10: Duo extras

**Goal:** the parts we have built again and again on real panels. In Filament these usually come from separate plugins or custom code.

Each is off until `php artisan duo:add <name>` is run, and none may slow down a panel that doesn't use it.

| # | Extra | What it includes |
|---|---|---|
| 10.1 | `permissions` | Roles screen with one row per module and its actions as checkboxes. Generates permissions from resources, pages and widgets. Roles per tenant. Built on spatie/laravel-permission |
| 10.2 | `activity` | Action log: who changed what, before and after, with filters. A history tab for any record. Sensitive fields are hidden |
| 10.3 | `recycle-bin` | One screen for everything soft-deleted, with restore, permanent delete and automatic emptying |
| 10.4 | `settings` | Typed settings pages stored in the database, per app or tenant, cached, with encrypted values |
| 10.5 | `impersonate` | Sign in as another user, with a permanent banner, one-click return and log entries. Limited by policy |
| 10.6 | `app` | Installable app: manifest and icons made from your logo and seed colour, offline page, install prompt, update notice |
| 10.7 | `push` | Web push notifications for any Laravel notification, with a per-device switch |
| 10.8 | `app-lock` | Covers the panel after some minutes away. Unlock with a passkey |
| 10.9 | `announcements` | Banners and "what's new" messages for chosen roles or tenants, with dates |
| 10.10 | `schedule` | Day, week and month calendar. Day view can put people or rooms in columns. Drag to move, click to add, clash check |
| 10.11 | `board` | Kanban board from an enum or relation, with drag between columns |
| 10.12 | `comments` | Notes and mentions on any record |
| 10.13 | `health` | Page showing queue, cron, storage, mail and version status, for people without server access |

- [ ] 10.14 A written guide for running Duo on cPanel: no Node, no SSH, cron-driven queue, storage without symlinks.

**Done when:** each extra has its own docs page and tests, and adding then removing one leaves no trace except its data. **Release `0.5` beta.**

### Phase 11: Ecosystem

**Goal:** other people can learn it, extend it and move to it.

**Plugins**
- [ ] 11.1 Plugin contract to register resources, pages, widgets, assets, hooks and settings on a panel. Our own extras use the same contract and nothing private.
- [ ] 11.2 Plugin skeleton repository with tests and CI ready.
- [ ] 11.3 Render hooks and CSS hooks documented as public API.

**Moving from Filament**
- [ ] 11.4 `duo:convert`: rewrites Filament 4 and 5 resources, forms, tables and actions with Rector, and lists what needs manual work.
- [ ] 11.5 Duo and Filament can run side by side in one app on different paths, so a team can move one screen at a time.
- [ ] 11.6 Migration guide based on converting a real Filament panel.

**Learning**
- [ ] 11.7 Docs site: guides, a page per component with live examples, search, versions.
- [ ] 11.8 Public demo that resets itself, and a full example app (a clinic: clients, appointments, invoices).
- [ ] 11.9 Starter kit for `laravel new acme --using=VENDOR/duo-starter-kit`, reducing the quick start to one command.
- [ ] 11.10 Laravel Boost guidelines and skills inside the package, and `llms.txt`, so AI assistants write correct Duo code.
- [ ] 11.11 IDE support: complete generics and docblocks, tested with Larastan in a sample app.
- [ ] 11.12 Short video for the quick start.

**Community**
- [ ] 11.13 Translations: English first, then French, Arabic, Portuguese and Spanish. A command finds missing keys.
- [ ] 11.14 Discussions or Discord, a public board, labelled first issues, and an RFC process for API changes.
- [ ] 11.15 Plugin directory page.

**Done when:** a plugin made outside the team works, and a real Filament panel has been converted by following the guide. **Release `0.9`.**

### Phase 12: Hardening and 1.0

**Goal:** something people can trust in production for years.

- [ ] 12.1 API review: every public method is named consistently. Everything else is marked `@internal`.
- [ ] 12.2 Speed pass against Phase 5 and 8 budgets, including on a slow phone profile and shared-hosting CPU.
- [ ] 12.3 Accessibility audit to WCAG 2.2 AA, with keyboard and with NVDA and VoiceOver.
- [ ] 12.4 Security review by someone outside the project. Test uploads, mass assignment, tenant isolation, authorization bypass, XSS in the rich editor and formula injection.
- [ ] 12.5 Strict CSP mode tested across the demo app.
- [ ] 12.6 Octane, `route:cache`, `config:cache` and multi-server checks.
- [ ] 12.7 Browser support: current and previous major versions of Chrome, Edge, Firefox and Safari, on desktop, iOS and Android.
- [ ] 12.8 `duo:upgrade` for changes between versions, tested from `0.5` to `1.0`.
- [ ] 12.9 At least three production panels running a release candidate for a month with no critical bug.
- [ ] 12.10 Every "1.0" row in the [parity list](docs/FILAMENT-PARITY.md) is done or openly moved to later.

**Done when:** all of the above. **Release `1.0`.**

### Phase 13: After 1.0

Not promised, roughly in order of interest:

- Report builder with scheduled email delivery.
- Printable and PDF record views (invoices, letters).
- Visual resource builder that writes normal PHP files.
- Drag-and-drop dashboards saved per user.
- Workflow and approval steps on records.
- Offline drafts for forms.
- REST API generated from resources.
- AI helpers: ask questions about a table, fill a form from a document. Bring your own provider and key.
- More looks built on the same tokens.
- SQL Server support.
- Splitting the package so forms or tables can be installed alone, if people ask.

---

## 8. Definition of done

A component or feature is finished when all of these are true:

1. It works in light and dark, at 320, 768 and 1440 px, and right to left.
2. It works with keyboard only and has no axe violations.
3. It follows the design rules in section 5.
4. It works outside a panel, unless it is about panels.
5. It appears on the view model, so a hand-written screen can use it.
6. Text is translatable, and dates and money follow the locale.
7. It has unit tests, a feature test, and a browser test if it has JavaScript.
8. Authorization and tenant scoping are tested where they apply.
9. It has a docs page with a working example, and a gallery entry.
10. It adds no script to pages that don't use it.

---

## 9. Releases and support

- **Before 1.0:** minor versions may break things. Every break is in the changelog with its fix. Anyone using it in production should pin the minor version.
- **From 1.0:** semantic versioning. Breaking changes only in major versions, at most once a year, each with an automatic upgrade command.
- **Support:** bug fixes for the previous major version for 12 months and security fixes for 24 months, the same as Filament.
- **Laravel:** a new Laravel version is supported within four weeks of its release. Old ones are dropped only in a minor or major release after their security support ends.
- **Security reports:** private, through GitHub advisories, with a first answer within three days.

---

## 10. Risks

| Risk | How serious | What we do |
|---|---|---|
| **The project is too big for a small team.** Filament has had years and many contributors | High | Usable alpha at Phase 6. Own panels as first users. The cut list in section 11 |
| **"Duo" is already used by other software companies** | Medium | A distinctive vendor name, always "Duo, an admin framework for Laravel" in full on first mention, and a trademark search before the public launch |
| **No reason to switch from Filament** | High | Lead with the four reasons in section 1. Show the ejected screen and the phone view first |
| **Chasing Filament forever.** It ships features every few weeks | Medium | Parity is measured against 5.12, as of December 2026. Later features are judged on merit |
| **View models make rendering slow or complicated** | Low | Prototyped: under half of Filament's time for the same table. Budgets in CI keep it there |
| **Rich editor and nested dialogs swallow the schedule** | Medium | Nested dialogs are prototyped and work three deep. The editor comes after the alpha |
| **Breaking changes in Livewire** | Medium | Livewire is used through a thin layer of our own. CI also tests its development version weekly |
| **A security hole in an admin panel exposes customer data** | Medium | Rules in section 4, the isolation assertion, an outside review before 1.0 |
| **One maintainer** | Medium | Decision records, contributor docs from day one, at least two people able to release by 1.0 |

---

## 11. What to cut first

If progress is slower than hoped, move these to after 1.0, in this order:

1. Board, comments and announcements (10.9, 10.11, 10.12)
2. App lock and web push (10.7, 10.8)
3. Code editor and Markdown editor (7.7)
4. Card grid and custom table layouts (5.22)
5. Bubble, scatter, polar and radar charts (part of 8.9)
6. Nested resources (part of 6.5)
7. Saved views (8.7)
8. The Filament converter (11.4), keeping the written guide

**Never cut:** phone layouts, the view-model rule, `duo:eject`, strict authorization, tenant isolation tests, accessibility, and docs. They are why Duo exists.

---

## 12. Decisions

**1. The name is Duo.** *Decided 23 December 2026.* Described in full as "Duo, an admin framework for Laravel". Laravel's [trademark policy](https://laravel.com/legal/trademark) requires permission for names that start with "Laravel" and for the word in a domain name, so neither is used.

**2. Everything here is free.** *Decided 23 December 2026.* The core and every extra in Phase 10 are MIT licensed and stay free. Paid add-ons, such as premium plugins or themes, are possible later and would live outside this repository. Before anything is sold, get Laravel's agreement on how its name is used, because its policy stops covering a project once it becomes commercial.

**3. The design code is ours to publish.** *Confirmed by its author, 23 December 2026.*

**4. Shadows.** *Open.* The existing panels disagree: the newest are flat with hairline outlines, an older one uses soft shadows. Until this is decided, Duo is flat by default with soft shadows as a setting.

---

## Sources

- [Filament 5 documentation](https://filamentphp.com/docs), [version support policy](https://filamentphp.com/docs/introduction/version-support-policy) and [releases](https://github.com/filamentphp/filament/releases), checked 23 December 2026 (latest version 5.12.7)
- [Laravel 13 release notes and support table](https://laravel.com/docs/13.x/releases)
- [Laravel trademark policy](https://laravel.com/legal/trademark)
- [Laravel Boost: third-party packages](https://laravel.com/docs/13.x/boost)
- [Google Sans, licence history](https://en.wikipedia.org/wiki/Product_Sans) and [Fontsource package](https://www.npmjs.com/package/@fontsource-variable/google-sans) (OFL-1.1)
- [Material Symbols package](https://www.npmjs.com/package/@material-symbols/svg-400) (Apache-2.0)
- Line counts and file sizes were measured on an installed copy of Filament 5.7.5
