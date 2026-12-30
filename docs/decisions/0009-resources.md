# 9. A resource finds its records in one place, and its screens are files that may be there

*December 2026*

**Decision.**

- A resource is one class with static methods. It describes the form and the table, and the pages are ordinary Livewire components that ask it.
- **Every record comes through `query()` of the resource**: in the list, on the pages, for every button, for the previous and the next record, and for the parent of a nested resource. There is no other way to get one. What `query()` leaves out answers "not found", the same as a number that doesn't exist.
- The policy is asked when a page opens, again on every request, and for each button. A policy without the method that is needed is a mistake while developing, and "no" on a live site. A model without a policy needs `$needsPolicy = false`, in words.
- `duo:eject` writes a Blade file in a fixed place, `resources/views/duo/{panel}/{resource}/{part}.blade.php`. If the file is there, it is used. Nothing else is written down anywhere.
- The generator writes only what it can see in the database and the model. It leaves out what a model hides, and columns that it doesn't understand.
- Before and after a page saves there are methods to override, and no list of closures.

**Why.**

- In many admin panels the list has a scope and the page for editing doesn't. Whoever types another number in the address then sees a record of somebody else. With one place, forgetting it isn't possible.
- A policy that is missing is easy to overlook, because everything works. If it stops the page while developing, it is found on the first day.
- With a setting that says which view to use, there are two things to undo. With a file that is or isn't there, deleting it is enough, and anyone can see from the folder which screens were taken over.
- A page is a class already. A method with a clear name can be found by an editor, can be tested, and has `$this->record`.

**What it costs.** `table()` can't show records that `query()` leaves out, also when that would be harmless. A new column in the resource doesn't appear by itself in a list that was taken over; a new field does, at the end of the form. And because pages are Livewire components, their methods have to be `protected`, or the browser could call them.
