import { hold, near, rtl, topDialog } from './dom';
import { close as closePanel } from './panel';

/**
 * Dialogs and sheets, on the browser's own <dialog>. They open in one of two ways:
 *  - on the page: a button with opens="some-id"
 *  - by the server: <x-duo::dialog :open="$editing">, which sets data-duo-shown on the box around it
 */

/** Those that are open, from the lowest up, and what was pressed to open each. */
const openers = new Map<HTMLDialogElement, HTMLElement | null>();
const openedByServer = new WeakSet<HTMLDialogElement>();
const closingByServer = new WeakSet<HTMLDialogElement>();
let pressed: HTMLElement | null = null;
let pressedOutside: HTMLDialogElement | null = null;

const FIELDS = ':is(input:not([type="hidden"]), select:not([tabindex="-1"]), textarea, .duo-combo-button):not(:disabled)';

/** Only the one on top darkens what is behind it, so that the page never gets darker and darker. */
function darkenOnce(): void {
    [...openers.keys()].filter((dialog) => dialog.open).forEach((dialog, at, all) => dialog.toggleAttribute('data-duo-under', at < all.length - 1));
}

/** A small sheet that opens below its button, where the screen has room for that. */
function placeAt(dialog: HTMLDialogElement, button: HTMLElement | null): void {
    const from = button?.getBoundingClientRect();

    if (!from) return;

    const width = 22 * parseFloat(getComputedStyle(document.documentElement).fontSize);
    hold(dialog, 'style');
    dialog.style.setProperty('--duo-x', `${Math.max(8, Math.min(rtl(dialog) ? from.left : from.right - width, innerWidth - width - 8))}px`);
    // Never so low that there is hardly any room left.
    dialog.style.setProperty('--duo-y', `${Math.max(8, Math.min(from.bottom + 4, innerHeight - 320))}px`);
}

export function openDialog(dialog: HTMLDialogElement): void {
    if (dialog.open) return;

    // Safari doesn't focus a button that is clicked, so remember what was pressed. A menu item is gone by now: use its button.
    const active = document.activeElement;
    const from = active instanceof HTMLElement && active !== document.body ? active : pressed;
    openers.set(dialog, from?.closest('[popover]')?.closest('[data-duo-menu]')?.querySelector<HTMLElement>('button, a') ?? from);

    closePanel();
    if (dialog.matches('.is-anchored')) placeAt(dialog, openers.get(dialog) ?? null);
    dialog.showModal();
    darkenOnce();
    (dialog.querySelector<HTMLElement>('[autofocus]')
        ?? dialog.querySelector<HTMLElement>(`.duo-dialog-body ${FIELDS}`)
        ?? dialog.querySelector<HTMLElement>('.duo-dialog-actions :is(button, a)'))?.focus();
    document.dispatchEvent(new Event('duo:dialog'));
}

function returnFocus(dialog: HTMLDialogElement): void {
    const opener = openers.get(dialog);
    openers.delete(dialog);
    darkenOnce();
    document.dispatchEvent(new Event('duo:dialog'));

    if (opener?.isConnected && opener.checkVisibility()) {
        opener.focus();

        return;
    }

    // The button went away with its row. Go to the dialog below, or else to the page's heading.
    const heading = topDialog()?.querySelector<HTMLElement>('.duo-dialog-title')
        ?? document.querySelector<HTMLElement>('main h1')
        ?? document.querySelector<HTMLElement>('h1');

    heading?.setAttribute('tabindex', '-1');
    heading?.focus();
}

/** Brings the dialogs in line with what the server last said. */
export function syncDialogs(): void {
    // Removed from the page while open. The top one first, so that the focus ends up where it all began.
    for (const dialog of [...openers.keys()].reverse()) {
        if (!dialog.isConnected) returnFocus(dialog);
    }

    for (const host of document.querySelectorAll('[data-duo-host]')) {
        const dialog = host.querySelector<HTMLDialogElement>(':scope > dialog');

        if (!dialog) continue;

        if (host.hasAttribute('data-duo-shown')) {
            // If it is in the list already, someone is just closing it: the browser reports that a moment later.
            if (!dialog.open && !openedByServer.has(dialog)) {
                openedByServer.add(dialog);
                openDialog(dialog);
            }
        } else if (dialog.open && openedByServer.has(dialog)) {
            closingByServer.add(dialog);
            dialog.close();
        }
    }
}

document.addEventListener('close', (event) => {
    if (!(event.target instanceof HTMLDialogElement) || !openers.has(event.target)) return;

    const dialog = event.target;
    openedByServer.delete(dialog);

    if (closingByServer.delete(dialog)) {
        // The server closed it, so wire:close must not report it back.
        event.stopImmediatePropagation();
    } else {
        dialog.closest('[data-duo-host]')?.removeAttribute('data-duo-shown');
    }

    returnFocus(dialog);
    syncDialogs(); // in case the server opened it again in the meantime
}, true);

document.addEventListener('pointerdown', (event) => {
    pressed = near(event, 'button, a, [tabindex]');

    const dialog = event.target instanceof HTMLDialogElement && event.target.hasAttribute('data-duo-dismissible') ? event.target : null;
    const box = dialog?.getBoundingClientRect();
    pressedOutside = box && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) ? dialog : null;
}, true);

document.addEventListener('click', (event) => {
    if (pressedOutside && event.target === pressedOutside) pressedOutside.close();

    if (near(event, '[data-duo-close]')) near<HTMLDialogElement>(event, 'dialog')?.close();

    const id = near(event, '[data-duo-open]')?.dataset.duoOpen;
    const dialog = id ? document.getElementById(id) : null;

    if (dialog instanceof HTMLDialogElement) openDialog(dialog);
    else if (id) console.warn(`Duo: there is no dialog with the id "${id}" on this page.`);
});
