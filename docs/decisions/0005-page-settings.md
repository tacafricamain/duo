# 5. Page settings are static, and read only if they are there

*December 2026*

**Decision.** A page or widget sets its title, icon, width and so on with `protected static` properties. The base class doesn't declare them. It looks whether the class has one, and otherwise uses a default. Every setting also has a method, for values that aren't fixed. Those methods are `protected` unless the menu or a route needs them without a page, and then they are static.

**Why.**

- A page is a Livewire component, and its public properties are its data. `public string $title` for a form field has to work on a page that also has a title. If the base class declared `$title`, PHP would refuse that.
- A property that isn't declared in the base class can have a narrower type in yours, so your editor and PHPStan know more.
- The browser can call every public method of a Livewire component. A public `getTitle()` would let anyone call it, and one that you override may do more than you want to share.

**What it costs.** A misspelt setting is ignored without a message, and an editor can't suggest the names. The generated files and the comment on `Page` list them. `duo:doctor` can check for them later.
