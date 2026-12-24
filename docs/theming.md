# Theming

## Your colour

Set one colour, as a six-digit hex value. In `.env`:

```bash
DUO_COLOR="#146c2e"
```

Every other colour follows: tints for fields, the active navigation item, soft backgrounds, and all of dark mode. Grey text, and the red, green and yellow for errors, success and warnings, stay the same.

If white text can't be read on your colour, buttons and links use a darker version of it. To find out:

```php
use Duo\Support\Colors\Palette;

Palette::from('#facc15')->adjusted;         // true
Palette::from('#facc15')->light['primary']; // the darker yellow that is used
```

**A colour per customer.** Give the shell a colour, and it is used for that page only:

```blade
<x-duo::shell title="Home" color="#7c3aed">
    <x-duo::page title="Purple" />
</x-duo::shell>
```

In your own layout: `<x-duo::head color="#7c3aed" />`.

## Light and dark

`DUO_THEME` can be `light`, `dark` or `system`, which follows the device. Let people choose with a switch. Their choice is remembered in the browser:

```blade
<x-duo::theme-switch />
```

In the account menu of the shell: `<x-duo::account-menu name="Ada Example" themes>`.

`data-duo-theme` works on any element, so part of a page can be dark:

```blade
<div class="duo-card" data-duo-theme="dark">Always dark</div>
```

## Your own CSS

Duo's CSS is in a [cascade layer](https://developer.mozilla.org/docs/Web/CSS/@layer) called `duo`. CSS outside a layer always wins, however simple the selector is. Load yours after `<x-duo::head />` and write:

```css
.duo-button { border-radius: 8px; }
```

Or change the variables. These are the ones made for it:

| Variable | Default | For |
|---|---|---|
| `--duo-font` | Google Sans | All text |
| `--duo-shape-xs` to `--duo-shape-xl` | 4, 8, 12, 16, 28px | Corners |
| `--duo-shape-full` | 9999px | Pills and circles |
| `--duo-drawer` | 16rem | Width of the navigation |
| `--duo-rail` | 4.5rem | Its width when collapsed |
| `--duo-topbar` | 4rem | Height of the top bar |
| `--duo-fast`, `--duo-slow` | 150ms, 300ms | Movement. 0 when someone's device asks for less |
| `--duo-raised` | A hairline | Edge or shadow of menus and dialogs |

```css
:root {
    --duo-font: 'Inter', sans-serif;
    --duo-shape-full: 8px; /* square buttons */
}
```

### Colours in your own CSS

Use Duo's colours, and your parts follow the theme and the brand colour:

```css
.my-box { background: var(--duo-hover); color: var(--duo-text); }
```

| Variable | For |
|---|---|
| `--duo-surface` | Behind everything: the bar and the navigation |
| `--duo-sheet` | Content, cards, dialogs |
| `--duo-hover` | Hovered rows, tinted cards |
| `--duo-menu` | Menus, search |
| `--duo-field`, `--duo-field-hover` | Form fields |
| `--duo-track` | Meters, placeholders while loading |
| `--duo-text`, `--duo-text-muted` | Text |
| `--duo-outline`, `--duo-hairline` | Lines around buttons, lines between things |
| `--duo-primary`, `--duo-on-primary` | Main buttons and links, and the text on them |
| `--duo-primary-soft`, `--duo-on-primary-soft` | Avatars, notes |
| `--duo-active`, `--duo-on-active` | The chosen item |
| `--duo-error`, `--duo-on-error`, `--duo-error-soft`, `--duo-on-error-soft` | Errors |
| `--duo-success`, `--duo-success-soft`, `--duo-on-success-soft` | Success |
| `--duo-warning`, `--duo-warning-soft`, `--duo-on-warning-soft` | Warnings |

An `on-` colour is the text for the background with the same name, and is always readable on it.

### Small layout helpers

For arranging things without writing CSS: `duo-stack` (below each other), `duo-row` (next to each other, wrapping), `duo-grid` (as many columns as fit), `duo-muted` (grey text) and `duo-sr` (only for screen readers). Set the smallest column width of a grid with `--duo-min`.

```blade
<div class="duo-grid" style="--duo-min: 14rem">
    <x-duo::card title="One" />
    <x-duo::card title="Two" />
</div>
```

## Shadows

Duo is flat, with thin lines around menus and dialogs. For soft shadows, set `'shadows' => true` in `config/duo.php`.

## Fonts

Google Sans is served from your own site, so nothing is loaded from Google. It covers Latin languages, Vietnamese and the dotted letters of Yoruba and Igbo. Its files have no `₦` sign, so that one character is drawn in Arial. For Arabic, Greek, Cyrillic and others the device's own font is used. To use another font, set `--duo-font`.

## With Tailwind 4

Duo works next to Tailwind without settings: its components sit above Tailwind's reset, and utilities win over the components.

```blade
<x-duo::button class="mt-4 w-full">Continue</x-duo::button>
```

Keep `<x-duo::head />` before `@vite`. To use Duo's colours and corners as utilities, such as `bg-duo-hover` or `rounded-duo-lg`, import them in `resources/css/app.css`:

```css
@import 'tailwindcss';
@import '../../public/vendor/duo/tailwind.css';
```

## Changing a component's HTML

Copy the Blade files into your app, and delete the ones you don't change:

```bash
php artisan vendor:publish --tag=duo-views
```

Your copies don't get later fixes, so try CSS first.

## Content security policy

Duo's inline script and style use the nonce from Laravel's `Vite::useCspNonce()`. Meters and grids set their width with a `style` attribute, so `style-src-attr` needs `'unsafe-inline'`.
