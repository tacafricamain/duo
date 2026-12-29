# Phones, accessibility and languages

## What you get for free

**Phones and tablets.** Below 1024 pixels the navigation is a drawer that opens over the page, and everything you tap is at least 48 pixels, even where it looks smaller. Below 640 pixels as well:

- `bottom` items are a bar at the bottom
- search in the top bar is an icon that opens over the bar
- dialogs fill the screen, except those with `size="sm"`
- the calendar and `side="bottom"` sheets come from below
- in lists, the `status` moves under the text

A page never scrolls sideways. A wide table scrolls inside itself.

**Keyboard.**

| Where | Keys |
|---|---|
| Menus | Up, Down, Home, End, or a letter. Escape closes |
| Tabs with panels | Left, Right, Home, End |
| Select | Type to search. Up, Down, Page Up, Page Down, Enter. Escape closes |
| Calendar | Arrows for days, Page Up and Page Down for months, with Shift for years |
| Dialogs | Escape closes the one on top. Tab stays inside |
| Actions | [Shortcuts of your own](actions/actions.md#with-the-keyboard), which screen readers mention |
| Every page | The first Tab offers "Skip to content" |

You can also type dates straight into the field.

**Screen readers.** Labels, hints and errors are tied to their fields. Messages are announced. Icons are silent.

**Windows contrast themes.** Whatever is chosen, on or filled is shown in the system's own colours.

**Motion.** Nothing slides or fades if the device asks for less motion.

## What is up to you

- **Labels.** Give every field a `label`, or an `aria-label` where there is no room. `icon-button`, `menu`, `table`, `tabs` and `meter` need one too.
- **Name the action.** "Save client", not "Submit". For a menu in a row: `label="Actions for Ngozi"`.
- **One `<h1>`.** `page` makes it from its `title`. Use `level` on cards inside cards.
- **Not only colour.** A chip has words, so it is fine. A red number alone isn't.

## Languages

Duo's own words, such as "Close" and "Next page", are in English. To translate or change them:

```bash
php artisan vendor:publish --tag=duo-lang
```

Then copy `lang/vendor/duo/en` to your language and translate `ui.php`. The names of months and weekdays, and the first day of the week, follow Laravel's locale without translating.

## Right to left

The shell looks at Laravel's locale and turns the page around for Arabic, Hebrew, Persian, Urdu and others. In your own layout, set `dir="rtl"` on `<html>`. To force it: `<x-duo::shell dir="rtl">`.

In your own CSS, write `margin-inline-start` and not `margin-left`, and it turns around too.
