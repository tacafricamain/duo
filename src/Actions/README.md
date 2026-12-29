# Actions

Buttons and their dialogs: opening, submitting, authorizing, and the built-in create, edit and delete.

- `Action` is what a developer describes. `Concerns/` has its settings by subject, and the built-in ones extend it.
- `WithActions` is the trait for a Livewire component, and the only way in from the browser.
- `Dialogs` keeps which dialogs are open, and runs what someone submits. [Why it works like this](../../docs/decisions/0007-actions.md).
- `Place` is where a button is: on the page, in a field, or in a dialog. It makes the path that the browser sends back.
- `Views/` is what the Blade files in `resources/views/actions` get.

How to use it: [docs/actions](../../docs/actions/actions.md).

Which modules it may use: [tests/Architecture/modules.php](../../tests/Architecture/modules.php).
