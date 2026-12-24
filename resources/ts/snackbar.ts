/** Short messages at the bottom of the screen. */

export interface Snackbar {
    message: string;
    tone?: 'success' | 'error';
    /** A button, such as Undo. It runs your function, or sends an event that Livewire can listen to. */
    action?: { label: string; run?: () => void; event?: string; detail?: unknown };
    seconds?: number;
}

let last: HTMLElement | null = null;

function host(): HTMLElement | null {
    const box = document.querySelector<HTMLElement>('[data-duo-snackbars]');

    // It was inside a dialog that the server took away.
    if (!box && last) document.body.append(last);

    return last = box ?? last;
}

/** Puts the messages in the open dialog, because the browser blocks clicks on everything outside it, or back on the page. */
export function raise(): void {
    const box = host();
    if (!box) return;
    const parent = [...document.querySelectorAll('dialog:modal')].at(-1) ?? document.body;
    if (box.parentElement !== parent) parent.append(box);
    else if (box.matches(':popover-open')) box.hidePopover();
    box.showPopover();
}

export function snackbar(input: string | Snackbar): void {
    const { message, tone, action, seconds = action ? 10 : 6 } = typeof input === 'string' ? { message: input } as Snackbar : input;
    const box = host();

    if (!box) {
        console.warn('Duo: add <x-duo::snackbars /> to the page to show messages.');

        return;
    }

    raise();

    const bar = document.createElement('div');
    bar.className = `duo-snackbar${tone ? ` is-${tone}` : ''}`;
    const text = document.createElement('span');
    text.textContent = message;
    bar.append(text);

    if (action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'duo-button is-text';
        button.textContent = action.label;
        button.onclick = () => {
            bar.remove();
            action.run?.();
            if (action.event) window.dispatchEvent(new CustomEvent(action.event, { detail: action.detail ?? {} }));
        };
        bar.append(button);
    }

    const dismiss = document.createElement('button');
    dismiss.type = 'button';
    dismiss.className = 'duo-icon-button';
    dismiss.setAttribute('aria-label', box.dataset.duoCloseText!);
    dismiss.innerHTML = '<svg class="duo-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>';
    dismiss.onclick = () => bar.remove();
    bar.append(dismiss);
    box.append(bar);
    if (box.childElementCount > 3) box.firstElementChild!.remove();

    // Stays while someone is reading it or about to use its button.
    let left = seconds * 1000;
    const tick = window.setInterval(() => {
        if (!bar.isConnected) return clearInterval(tick);
        if (!bar.matches(':hover, :focus-within') && !document.hidden && (left -= 250) <= 0) bar.remove();
    }, 250);
}

window.addEventListener('duo-snackbar', (event) => snackbar((event as CustomEvent<Snackbar>).detail));

/** A message that came along with a redirect. */
export function showFlashed(): void {
    const box = host();
    const message = box?.dataset.duoMessage;
    if (!box || !message) return;
    delete box.dataset.duoMessage;
    snackbar(JSON.parse(message));
}
