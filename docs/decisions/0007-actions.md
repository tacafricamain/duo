# 7. A button says which action it is, and never what it may do

*December 2026*

**Decision.**

- An action exists only in PHP, and is made again for every request. The browser gets a path, such as `edit` or `dialog-0:refuse`, and the key of the record, signed for this user and this place.
- Which dialogs are open is in Livewire's own snapshot, which the browser can't change. Each request goes through them from the lowest up, finds every action again, and asks again whether this person may use it. If the answer changed, that dialog closes, together with those above it.
- What was typed is in one public array of the component, with a separate part for each dialog. Only fields that this person can see and change are read from it.
- While a dialog is open, only the dialog is drawn again, and the page behind it when something was done.
- An ability without an answer is a mistake: a policy without the method stops the page while developing. On a live site the answer is no.
- A button in a notification has no PHP behind it, only an address or an event.

**Why.**

- A permission that is only checked when a button is drawn protects nothing: anyone can send the request. Checking it when the dialog opens isn't enough either, because a dialog can stay open for an hour.
- A closure can't travel to the browser, and serializing it is fragile and dangerous. Finding it again by name costs little, because an action is a small object.
- The key of a record in a list has to come back from the browser. Without a signature, someone could change it to one that the list doesn't show them.
- A dialog on a page with a long table has to open quickly on a phone. Drawing the table again for that is the most common reason that admin panels feel slow.
- A notification may be read days after it was sent, on another page. Whatever object it came from is gone.

**What it costs.** An action has to be found under the same name in the next request. One whose name depends on something that changes in between isn't there any more, and its dialog closes with a message. Code after `action()` that needs the page to look different has to change something the page is drawn from, as always in Livewire.
