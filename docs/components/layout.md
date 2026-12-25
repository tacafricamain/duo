# Layout

[All components](../README.md)

## The app shell

### `<x-duo::shell>`

A whole page: top bar, navigation, content, and a bottom bar on phones. Put it in your layout file. The pages of a [panel](../panels/panels.md) have it already.

```blade
<x-duo::shell title="Clients" brand="Example Clinic" home="/">
    <x-slot:search>
        <x-duo::search placeholder="Search clients" />
    </x-slot:search>

    <x-slot:end>
        <x-duo::icon-button icon="notifications" label="Notifications" opens="notifications" size="lg" />
        <x-duo::account-menu name="Ada Example" email="ada@example.com" role="Administrator">
            <x-duo::menu-item icon="person" href="/profile">Your profile</x-duo::menu-item>
            <x-duo::menu-item icon="logout" type="submit" form="sign-out">Sign out</x-duo::menu-item>
        </x-duo::account-menu>
    </x-slot:end>

    <x-slot:nav>
        <x-duo::nav-group>
            <x-duo::nav-item href="/" icon="home">Home</x-duo::nav-item>
            <x-duo::nav-item href="/clients" icon="group" badge="3">Clients</x-duo::nav-item>
        </x-duo::nav-group>
        <x-duo::nav-group label="Finance">
            <x-duo::nav-item href="/invoices" icon="receipt_long">Invoices</x-duo::nav-item>
        </x-duo::nav-group>
    </x-slot:nav>

    <x-slot:bottom>
        <x-duo::bottom-item href="/" icon="home">Home</x-duo::bottom-item>
        <x-duo::bottom-item href="/clients" icon="group">Clients</x-duo::bottom-item>
    </x-slot:bottom>

    <x-duo::page title="Clients">Your content.</x-duo::page>
</x-duo::shell>
```

| Setting | Default | |
|---|---|---|
| `title` | | Shown in the browser tab, followed by your app's name |
| `brand` | Your app's name | Text in the top bar |
| `logo` | | Address of an image to show in its place, or HTML such as an SVG |
| `logo-dark` | | Another one for dark mode |
| `logo-height` | `2rem` | |
| `home` | `/` | Where the brand leads |
| `sidebar` | `rail` | What the menu button does on a wide screen. `rail` shrinks the navigation to icons, `hidden` hides it, `fixed` leaves it there without a button |
| `color`, `theme` | From the config | A brand colour or theme for this page only. See [Theming](../theming.md) |
| `dir` | From the language | `ltr` or `rtl` |

| Slot | |
|---|---|
| `nav` | The navigation. Leave it out for a page without one |
| `bottom` | Up to five items for phones |
| `search`, `end` | Middle and end of the top bar |
| `start` | Beside the brand |
| `top` | A navigation in the top bar, for wide screens. Give the same links in `nav` for narrow ones |
| `banner` | Above everything |
| `head` | Extra tags for `<head>`, such as `@vite` |

What the menu button does on a wide screen is remembered. On a narrow one it opens a drawer.

### `<x-duo::nav-group>`

A list of navigation items, with an optional `label` above it.

With `collapsible`, people can fold it by its label, and that is remembered. `collapsed` starts it folded.

### `<x-duo::nav-item>`

| Setting | |
|---|---|
| `href`, `icon` | Required |
| `active` | Whether this is the current page. Worked out from the address if you leave it out: `/clients` is also current on `/clients/5` |
| `badge` | A number at the end |
| `badge-tone` | `error` (the default), `success`, `warning`, `primary` or `neutral` |

Put more items in the `items` slot to list them below this one.

### `<x-duo::bottom-item>`

An item in the bottom bar. Has `href`, `icon` and `active`, as above.

### `<x-duo::account-menu>`

The round button with the person's picture, and the menu behind it. Put [menu items](dialogs.md#x-duomenu-item) inside.

| Setting | |
|---|---|
| `name` | Required. Its first letters are shown if there is no photo |
| `email`, `role` | Shown in the menu |
| `photo` | Address of an image |
| `themes` | Adds the [theme switch](#x-duotheme-switch) |

### `<x-duo::apps>` and `<x-duo::app-tile>`

A launcher for the parts of a large system.

```blade
<x-duo::apps>
    <x-duo::app-tile href="/clients" icon="group">Clients</x-duo::app-tile>
    <x-duo::app-tile href="/finance" icon="payments">Finance</x-duo::app-tile>
</x-duo::apps>
```

### `<x-duo::theme-switch>`

Lets people choose light, dark or the same as their device. In the account menu, use its `themes` setting, because a menu may only have menu items inside.

## Inside a page

### `<x-duo::page>`

The space around your content, with the page's title.

```blade
<x-duo::page title="Clients" description="42 people">
    <x-slot:actions>
        <x-duo::button icon="add">Add client</x-duo::button>
    </x-slot:actions>

    Your content.
</x-duo::page>
```

| Setting | Default | |
|---|---|---|
| `title`, `description` | | Leave `title` out to write your own heading |
| `breadcrumbs` | | Names with their address, shown above the title: `['Clients' => '/clients', 'Ngozi' => null]` |
| `narrow` | `false` | For forms and text, which are hard to read when they are very wide |

### `<x-duo::card>`

```blade
<x-duo::card title="Contact" description="Only staff can see this.">
    <x-slot:actions>
        <x-duo::button variant="tonal" size="sm">Edit</x-duo::button>
    </x-slot:actions>

    0803 555 1200
</x-duo::card>
```

| Setting | Default | |
|---|---|---|
| `title`, `description` | | |
| `level` | `2` | Heading level. Use 3 for a card under another heading |
| `tinted` | `false` | A soft background without an outline |
| `flush` | `false` | No space inside, for a table or list that goes to the edges |
| `href` | | Makes the whole card a link. Don't put other links or buttons inside |

### `<x-duo::section>`

A part of a long form, with a title and its fields in columns. A line separates it from the next.

```blade
<x-duo::section title="Contact" description="How we reach them." :columns="2">
    <x-duo::input label="Phone" name="phone" />
    <x-duo::input label="Email" name="email" />
</x-duo::section>
```

Settings: `title` (required), `description`, `columns` and `level`. The `actions` slot is for buttons beside the title.

| Setting | Default | |
|---|---|---|
| `icon` | | Before the title |
| `collapsible` | `false` | People can close it. An update from Livewire leaves it as it is |
| `collapsed` | `false` | Starts closed |
| `errors` | 0 | How many mistakes there are inside. Shows a red dot beside the title, so that they are found when it is closed |

### `<x-duo::heading>`

The title line that pages, cards and sections use: `title`, `description` and `level`. What you put inside goes at the end of the line.

## Whole-screen layouts

### `<x-duo::focus>`

For long work, such as an assessment. Close, the title and Save stay in view.

```blade
<x-duo::focus title="New assessment" close="/clients">
    <x-slot:actions>
        <x-duo::button type="submit" form="assessment">Save assessment</x-duo::button>
    </x-slot:actions>

    <form id="assessment" method="post" action="/assessments">
        @csrf
        <x-duo::textarea label="What brings them here?" name="reason" />
    </form>
</x-duo::focus>
```

Settings: `title` and `close` (the address to go back to) are required. `close-label` changes the word "Close". `color`, `theme`, `dir` and the `head` slot are as in the shell.

### `<x-duo::sign-in>`

The look of a sign-in screen, for an app without a panel. The sign-in itself is then up to you, for example with Laravel Fortify. A [panel](../panels/users.md) has all of it.

```blade
<x-duo::sign-in title="Sign in" brand="Example Clinic" intro="Use your work account.">
    <form method="post" action="/login" class="duo-sign-in-form">
        @csrf
        <x-duo::input label="Email" name="email" type="email" autocomplete="username" required />
        <x-duo::input label="Password" name="password" type="password" autocomplete="current-password" required />
        <x-duo::checkbox label="Keep me signed in" name="remember" />

        <div class="duo-sign-in-actions">
            <x-duo::button variant="text" href="/forgot-password">Forgot password?</x-duo::button>
            <x-duo::button type="submit">Sign in</x-duo::button>
        </div>
    </form>
</x-duo::sign-in>
```

Settings: `title` (required), `brand`, `logo`, `logo-dark`, `logo-height`, `intro`, `color`, `theme`, `dir`. The `aside` slot goes below the intro, `foot` below the card and `head` in `<head>`.

### `<x-duo::logo>`

A logo that fits light and dark mode, or a name if there is no picture.

```blade
<x-duo::logo brand="Example Clinic" src="/logo.svg" dark="/logo-dark.svg" height="1.5rem" />
```

Settings: `brand` (your app's name if you leave it out, and what a screen reader says), `src`, `dark` and `height`. `src` and `dark` can be HTML too.

### `<x-duo::document>`

An empty page with Duo ready to use: `title`, `color`, `theme`, `dir` and the `head` slot. The layouts above are built on it.

### `<x-duo::head>`

Only the tags for `<head>`, for a layout of your own. See [Installation](../installation.md#in-a-layout-you-already-have). `color` sets a brand colour for this page.
