# Schemas

The component tree behind every form, dialog and page: state, layout, conditions, rules and saving.

- `Schema`: the tree, and the values in it. `Form` is one
- `Components`: the layouts, and `Component` and `Field` that everything extends
- `Concerns`: what a component can do, one thing per file
- `Views`: what a Blade file may know. Nothing else reaches it
- `Views/Drawing`: finds out which parts look different after a change

Why it works like this: [decision 6](../../docs/decisions/0006-forms.md).

Which modules it may use: [tests/Architecture/modules.php](../../tests/Architecture/modules.php).
