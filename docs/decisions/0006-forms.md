# 6. Forms are drawn in parts, and simple conditions run in the browser

*December 2026*

**Decision.**

- After a change to a live field, the server compares what every part of the form looks like with what it looked like before, and sends only the parts that differ. The rest of the page isn't drawn again. Any other call, such as saving, draws the whole page.
- `visibleWhen()` and its relatives are data, not code: a field, an operator and a value. The same question is answered in the browser, at once, and again on the server before anything is checked or saved.
- `visible()` and `disabled()` with a closure are only answered on the server, and what they hide never reaches the browser.
- A change from the browser is only accepted for a field that this user can see and change. Everything else it sends is put back.

**Why.**

- Drawing a long form again after every letter is slow, and it disturbs people: the cursor moves, open lists close. Splitting a form into Livewire islands by hand is work for the developer, and an island doesn't know which other parts depend on it. Comparing costs one drawing in memory and needs no choices.
- Showing a field because of another one is what most conditions do. A request for that is slow on a phone, and does nothing without a connection. Running PHP closures in the browser isn't possible, and strings of JavaScript in PHP can't be checked by the server and break a strict content security policy.
- Two kinds of conditions need two names. If one method did both, nobody could see which fields are secret.

**What it costs.** A condition that needs more than one comparison has to be a closure with a live field. The two halves of a condition, `src/Schemas/Condition.php` and `resources/ts/forms/conditions.ts`, have to change together. A page that shows a value of the form outside of the form has to ask for it with `redrawsPage()`.
