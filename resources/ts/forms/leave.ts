import { openDialog } from '../dialog';
import { afterUpdates, near, wireOf } from '../dom';

/** Asks before someone leaves a form with changes that aren't saved. */

/** What each form had when nothing was changed yet, by its id. */
const saved = new Map<string, string>();
let leaving = false;
let destination: string | null = null;
let here = { state: history.state as unknown, url: location.href };

const guards = (): HTMLElement[] => [...document.querySelectorAll<HTMLElement>('[data-duo-leave]')];

/** An empty field is the same as one that was never touched, whatever it is called. */
function simplify(value: unknown): unknown {
    if (Array.isArray(value)) return value.length ? value.map(simplify) : undefined;

    if (value !== null && typeof value === 'object') {
        const entries = Object.entries(value).map(([key, item]) => [key, simplify(item)] as const).filter(([, item]) => item !== undefined).sort(([a], [b]) => a < b ? -1 : 1);

        return entries.length ? Object.fromEntries(entries) : undefined;
    }

    return value === null || value === undefined || value === '' || value === false ? undefined : String(value);
}

function valuesOf(guard: HTMLElement): { id: string; values: string } {
    const { id, path } = JSON.parse(guard.dataset.duoLeave!) as { id: string; path: string };

    return { id, values: JSON.stringify(simplify(wireOf(guard)?.get(path))) ?? '' };
}

const changedForm = (): HTMLElement | undefined => leaving ? undefined : guards().find((guard) => {
    const { id, values } = valuesOf(guard);

    return saved.has(id) && saved.get(id) !== values;
});

document.addEventListener('duo-saved', (event) => saved.delete((event as CustomEvent<{ form: string }>).detail.form));

afterUpdates(() => {
    if (!window.Livewire) return;

    for (const guard of guards()) {
        const { id, values } = valuesOf(guard);
        if (!saved.has(id)) saved.set(id, values);
    }
});

// The browser asks this one itself, in its own words.
window.addEventListener('beforeunload', (event) => { if (changedForm()) event.preventDefault(); });

document.addEventListener('livewire:navigate', (event) => {
    const { url, history: isHistory } = (event as CustomEvent<{ url: URL; history: boolean }>).detail;
    const dialog = changedForm()?.querySelector('dialog');
    if (!dialog) return;

    event.preventDefault();
    destination = String(url);
    // The Back button has changed the address already.
    if (isHistory) history.pushState(here.state, '', here.url);
    openDialog(dialog);
});

document.addEventListener('livewire:navigated', () => {
    leaving = false;
    here = { state: history.state as unknown, url: location.href };
});

document.addEventListener('click', (event) => {
    if (!near(event, '[data-duo-leave-now]') || destination === null) return;

    leaving = true;
    near<HTMLDialogElement>(event, 'dialog')?.close();
    window.Livewire!.navigate(destination);
});

// The server sends people on after a save, or after a button such as Delete.
const listen = (): void => window.Livewire!.interceptRequest(({ onRedirect }) => onRedirect(() => { leaving = true; }));
window.Livewire ? listen() : document.addEventListener('livewire:init', listen);
