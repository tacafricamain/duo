# When something goes wrong

**"Duo's assets are not published yet"**

```bash
php artisan vendor:publish --tag=duo-assets --force
```

If the message stays, your site's public folder isn't Laravel's `public`, which is common on shared hosting. Tell Laravel where it is in `bootstrap/app.php`: `$app->usePublicPath('/home/you/public_html')`.

**The page has no styling at all.** Look in the browser's developer tools whether `vendor/duo/duo.css` loads. If the address is wrong, check `APP_URL` and `ASSET_URL`.

**My own CSS doesn't win.** It is loaded before `<x-duo::head />`, or it is inside a layer that comes before `duo`. Move `<x-duo::head />` up.

**Tailwind's `mt-4` works but Duo's buttons look plain.** `@vite` comes before `<x-duo::head />`. Swap them.

**"There is no icon called …"** Run the command in the message, or look up the name on [fonts.google.com/icons](https://fonts.google.com/icons).

**A resource isn't in the menu.** This person may not `viewAny` it, or the panel doesn't know it: does its provider have `->discoverResources()`? After `php artisan optimize`, new ones only appear when you run that again.

**"404" for a record that exists.** `query()` of the resource leaves it out for this person. For one that was deleted, set `$findsDeleted`.

**My test gets "403".** In a test the app isn't a developer's own computer, so your user model has to say [who may enter](panels/users.md#who-may-enter).

**A button isn't there.** The person who looks may not use it, or `visible()` says no. `explainRefusal()` shows it with the reason. See [Who may use it](actions/actions.md#who-may-use-it).

**"… asks who may … and nothing answers"** The policy of that model has no method for it. Add one, or say `->authorize(true)` for one button. On a live site the button or the page would just not be there, and the log says why. For a resource, see [Who may do what](resources/resources.md#who-may-do-what).

**"… can't be an action, because there is a property …"** Livewire components can't have a property and an action with the same name. Call the action `editClient` instead of `edit`, for example.

**A dialog doesn't open.** The browser's console says so if there is no dialog with that `id`. If PHP opens it, check that the property in `:open` really is `true`.

**A dialog that I closed can't be opened again.** Add `wire:close` so that your property goes back to `false`. See [Dialogs](livewire.md#dialogs).

**A dialog closes the parent form, or the form doesn't submit.** HTML doesn't allow a form inside a form. Put dialogs with `wire:submit` or `action` outside other forms.

**Blade shows an error about an unclosed `@if` or slot.** Blade doesn't see the end of a slot when text follows it directly. Put a space or a new line after `</x-slot>`.

**Messages don't show.** Your layout has no `<x-duo::snackbars />`. The shell, focus and sign-in layouts have it.

**An error isn't shown under its field.** It looks for the error under the field's `name` or `wire:model`. For another key, pass it yourself: `:error="$errors->first('other')"`.

**Two forms on one page have the same field.** Their ids are the same as well. Give one of them its own: `id="second-name"`.

Found a bug? [Open an issue](https://github.com/tacafricamain/duo/issues). Security problems go [here](../SECURITY.md) instead.
