import { topDialog } from './dom';

/** Short messages at the bottom of the screen. */

/** Such as Undo. It runs your function, sends an event that Livewire can listen to, or is a link. */
export interface SnackbarButton {
    label: string;
    run?: () => void;
    event?: string;
    detail?: unknown;
    url?: string;
    newTab?: boolean;
    /** What Duo's own Undo button sends to the component that deleted something, or to another one with actions. */
    undo?: string;
    component?: string;
}

export interface Snackbar {
    message: string;
    /** A line below the message. */
    text?: string;
    tone?: 'success' | 'warning' | 'error';
    action?: SnackbarButton | SnackbarButton[];
    /** 0 stays until someone closes it. */
    seconds?: number;
}

let last: HTMLElement | null = null;

function host(): HTMLElement | null {
    const box = document.querySelector<HTMLElement>('[data-duo-snackbars]');

    // It was inside a dialog that the server took away.
    if (!box && last) document.body.append(last);

    return last = box ?? last;
}

/** Moves the messages to the top of the screen where they would cover the buttons of the open dialog. */
function place(): void {
    const box = host();
    if (!box) return;
    box.classList.remove('is-top');
    const buttons = topDialog()?.querySelector('.duo-dialog-actions')?.getBoundingClientRect();
    const own = box.getBoundingClientRect();
    box.classList.toggle('is-top', !!buttons && own.top < buttons.bottom && own.bottom > buttons.top && own.left < buttons.right && own.right > buttons.left);
}

/** Puts the messages in the open dialog, because the browser blocks clicks on everything outside it, or back on the page. */
export function raise(): void {
    const box = host();
    if (!box) return;
    const parent = topDialog() ?? document.body;
    if (box.parentElement !== parent) parent.append(box);
    else if (box.matches(':popover-open')) box.hidePopover();
    box.showPopover();
    place();
    // A dialog that is still moving isn't where it will be.
    void Promise.allSettled((topDialog()?.getAnimations() ?? []).map((one) => one.finished)).then(place);
}

/** A component on this page that can bring back what was deleted. The one that deleted it may be gone, after a redirect. */
function undoer({ component = '' }: SnackbarButton): Wire | undefined {
    return [component, ...[...document.querySelectorAll('[wire\\:id]')].map((element) => element.getAttribute('wire:id')!)]
        .map((id) => window.Livewire?.find(id))
        .find((wire) => wire?.get('duoDialogs') !== undefined);
}

function makeButton(button: SnackbarButton, close: () => void): HTMLElement {
    const element = document.createElement(button.url ? 'a' : 'button');
    element.className = 'duo-button is-text';
    element.textContent = button.label;

    if (element instanceof HTMLAnchorElement) {
        element.href = button.url!;
        if (button.newTab) Object.assign(element, { target: '_blank', rel: 'noopener' });
    } else {
        element.type = 'button';
    }

    if (button.undo && !undoer(button)) {
        element.hidden = true;
        // Straight after a redirect, Livewire hasn't started yet.
        document.addEventListener('livewire:initialized', () => { element.hidden = !undoer(button); }, { once: true });
    }

    element.addEventListener('click', () => {
        close();
        button.run?.();
        if (button.event) window.dispatchEvent(new CustomEvent(button.event, { detail: button.detail ?? {} }));
        if (button.undo) void undoer(button)?.undoDuoDelete(button.undo);
    });

    return element;
}

export function snackbar(input: string | Snackbar): void {
    const { message, text, tone, action = [], seconds } = typeof input === 'string' ? { message: input } as Snackbar : input;
    const buttons = Array.isArray(action) ? action : [action];
    const box = host();

    if (!box) {
        console.warn('Duo: add <x-duo::snackbars /> to the page to show messages.');

        return;
    }

    raise();

    const bar = document.createElement('div');
    const close = (): void => bar.remove();
    bar.className = `duo-snackbar${tone ? ` is-${tone}` : ''}`;
    const words = document.createElement('span');
    words.textContent = message;

    if (text) {
        const more = document.createElement('small');
        more.textContent = text;
        words.append(' ', more);
    }

    const dismiss = document.createElement('button');
    dismiss.type = 'button';
    dismiss.className = 'duo-icon-button';
    dismiss.setAttribute('aria-label', box.dataset.duoCloseText!);
    dismiss.innerHTML = '<svg class="duo-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>';
    dismiss.onclick = close;
    bar.append(words, ...buttons.map((button) => makeButton(button, close)), dismiss);
    box.append(bar);
    if (box.childElementCount > 3) box.firstElementChild!.remove();
    place();

    if (seconds === 0) return;

    // Stays while someone is reading it or about to use its button.
    let left = (seconds ?? (buttons.length ? 10 : 6)) * 1000;
    const tick = window.setInterval(() => {
        if (!bar.isConnected) return clearInterval(tick);
        if (!bar.matches(':hover, :focus-within') && !document.hidden && (left -= 250) <= 0) close();
    }, 250);
}

window.addEventListener('duo-snackbar', (event) => snackbar((event as CustomEvent<Snackbar>).detail));

/** Messages that came along with the page, such as after a redirect. */
export function showFlashed(): void {
    const box = host();
    const messages = box?.dataset.duoMessages;
    if (!box || !messages) return;
    delete box.dataset.duoMessages;
    (JSON.parse(messages) as (string | Snackbar)[]).forEach(snackbar);
}
