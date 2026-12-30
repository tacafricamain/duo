/** Small helpers shared by the other files. */

export const rtl = (element: Element): boolean => getComputedStyle(element).direction === 'rtl';

/** The nearest matching element around whatever an event happened on. */
export const near = <T extends HTMLElement = HTMLElement>(event: Event, selector: string): T | null =>
    event.target instanceof Element ? event.target.closest<T>(selector) : null;

/** The dialog that someone can use now: the one on top. */
export const topDialog = (): HTMLDialogElement | undefined => [...document.querySelectorAll('dialog')].find((dialog) => dialog.matches(':modal:not([data-duo-under])'));

/** Whether the app answers. A browser without a network says it is offline, also if the app runs on the same computer. */
export async function reachable(): Promise<boolean> {
    return navigator.onLine || fetch(location.href, { method: 'HEAD', cache: 'no-store' }).then(() => true, () => false);
}

/** So that "jose" finds "José", and "eniola" finds "Ẹniọlá". */
export const plain = (text: string): string => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

/** Puts a text on the clipboard. */
export async function copyText(text: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        // Without https there is no clipboard, but this still works. In the open dialog, because nothing outside it can be selected.
        const field = document.createElement('textarea');
        const active = document.activeElement as HTMLElement | null;
        field.value = text;
        field.className = 'duo-sr';
        (topDialog() ?? document.body).append(field);
        field.select();
        document.execCommand('copy');
        field.remove();
        active?.focus();
    }
}

/** Tells the browser, Livewire and Alpine that a value changed. */
export function changed(field: HTMLElement): void {
    field.dispatchEvent(new Event('input', { bubbles: true }));
    field.dispatchEvent(new Event('change', { bubbles: true }));
}

/** The Livewire component around an element, as $wire. */
export function wireOf(element: Element): Wire | undefined {
    const id = element.closest('[wire\\:id]')?.getAttribute('wire:id');

    return id ? window.Livewire?.find(id) : undefined;
}

/** Runs once Livewire has set its values, and again after everything it updates. Without Livewire it runs once. */
export function afterUpdates(run: () => void): void {
    // A timeout, because Livewire fills in wire:model fields a moment after it has changed the page.
    const hook = (): void => {
        window.Livewire?.hook('morphed', () => setTimeout(run));
        // Only a part of the page.
        window.Livewire?.hook('island.morphed', () => setTimeout(run));
        setTimeout(run);
    };

    window.Livewire ? hook() : document.addEventListener('livewire:initialized', hook, { once: true });
    document.addEventListener('livewire:navigated', run);
    run();
}

const held = new WeakMap<Element, string[]>();

/** For what is up to the person using the page, such as which tab is open. An update leaves these attributes as they are. */
export const hold = (element: Element, ...names: string[]): void => void held.set(element, names);

/** Changes what the server drew to what is on the page, just before Livewire makes the page look like it. */
export function keepHeld(now: Element, next: Element): void {
    for (const name of held.get(now) ?? []) {
        const value = now.getAttribute(name);
        value === null ? next.removeAttribute(name) : next.setAttribute(name, value);
    }
}
