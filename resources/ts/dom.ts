/** Small helpers shared by the other files. */

export const rtl = (element: Element): boolean => getComputedStyle(element).direction === 'rtl';

/** The nearest matching element around whatever an event happened on. */
export const near = <T extends HTMLElement = HTMLElement>(event: Event, selector: string): T | null =>
    event.target instanceof Element ? event.target.closest<T>(selector) : null;

/** Tells the browser, Livewire and Alpine that a value changed. */
export function changed(field: HTMLElement): void {
    field.dispatchEvent(new Event('input', { bubbles: true }));
    field.dispatchEvent(new Event('change', { bubbles: true }));
}

/** Runs once Livewire has set its values, and again after everything it updates. Without Livewire it runs once. */
export function afterUpdates(run: () => void): void {
    // A timeout, because Livewire fills in wire:model fields a moment after it has changed the page.
    const hook = (): void => {
        window.Livewire?.hook('morphed', () => setTimeout(run));
        setTimeout(run);
    };

    window.Livewire ? hook() : document.addEventListener('livewire:initialized', hook, { once: true });
    document.addEventListener('livewire:navigated', run);
    run();
}
