import { near } from './dom';
import { snackbar } from './snackbar';

/** What buttons described in PHP need besides Livewire. Downloaded by pages that have one. */

/** A second click within this time, in milliseconds, is part of the first. */
const TWICE = 300;

const clicked = new WeakMap<Element, number>();
let openedAt = 0;

document.addEventListener('duo:dialog', () => { openedAt = performance.now(); });

/** So that a double click doesn't do something twice, or press the button of the dialog that the first click opened. */
function isExtra(event: MouseEvent, button: HTMLElement | null): boolean {
    const now = performance.now();

    if (event.detail > 1 && now - openedAt < TWICE && near(event, 'dialog')) return true;
    if (!button) return false;

    const isAgain = button.hasAttribute('data-loading') || now - (clicked.get(button) ?? -TWICE) < TWICE;
    if (!isAgain) clicked.set(button, now);

    return isAgain;
}

document.addEventListener('click', (event) => {
    const button = near(event, '[data-duo-action]');

    if (isExtra(event, button)) {
        event.preventDefault();
        event.stopImmediatePropagation();
    } else if (button && 'duoOptimistic' in button.dataset && button.ariaDisabled !== 'true') {
        predict(button);
    }
}, true);

// Someone who holds Enter means it once.
document.addEventListener('keydown', (event) => {
    if (event.repeat && event.key === 'Enter' && near(event, 'button, a')) event.preventDefault();
}, true);

document.addEventListener('click', (event) => {
    const button = near(event, '[data-duo-event]');

    if (button) window.dispatchEvent(new CustomEvent(button.dataset.duoEvent!, { detail: JSON.parse(button.dataset.duoDetail ?? '{}') }));
});

// --- optimistic(): show the result at once, and take it back if it fails.

let predicted: (() => void)[] = [];

function predict(button: HTMLElement): void {
    for (const name of ['aria-pressed', 'aria-checked']) {
        const was = button.getAttribute(name);

        if (was === null) continue;

        button.setAttribute(name, String(was !== 'true'));
        predicted.push(() => button.setAttribute(name, was));
    }

    const gone = button.dataset.duoOptimistic ? button.closest<HTMLElement>(button.dataset.duoOptimistic) : null;

    if (gone) {
        gone.hidden = true;
        predicted.push(() => { gone.hidden = false; });
        // The button went with it, so go on with the row that took its place.
        (gone.nextElementSibling ?? gone.previousElementSibling)?.querySelector<HTMLElement>('button, a')?.focus();
    }

    predicted.push(() => {});
}

function watchRequests(): void {
    window.Livewire!.interceptRequest(({ onError, onFailure }) => {
        const all = predicted;
        predicted = [];

        if (all.length === 0) return;

        const takeBack = (): void => {
            all.forEach((undo) => undo());
            const message = document.querySelector<HTMLElement>('[data-duo-snackbars]')?.dataset.duoFailedText;
            // A panel may have a message of its own for this.
            if (message && !document.body.dataset.duoErrors) snackbar({ message, tone: 'error' });
        };

        onError(takeBack);
        onFailure(takeBack);
    });
}

window.Livewire ? watchRequests() : document.addEventListener('livewire:init', watchRequests);

// --- /clients?action=edit&record=5 opened a dialog. Once it is closed, the address is that of the page.

let linked: HTMLDialogElement | null = null;

function findLinked(): void {
    linked = new URLSearchParams(location.search).has('action') ? document.querySelector('[data-duo-shown] > dialog[id^="duo-dialog-"]') : null;
}

document.addEventListener('duo:dialog', () => {
    if (!linked || (linked.isConnected && linked.open)) return;

    const url = new URL(location.href);
    url.searchParams.delete('action');
    url.searchParams.delete('record');
    history.replaceState(history.state, '', url);
    linked = null;
});

document.addEventListener('livewire:navigated', findLinked);
findLinked();
