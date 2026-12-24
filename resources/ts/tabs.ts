import { afterUpdates, near, rtl } from './dom';

/** <x-duo::tabs panels>: switches panels on the page. Tabs that are links need no script. */

const chosen = new Map<string, string>();
const tabs = (list: Element): HTMLElement[] => [...list.querySelectorAll<HTMLElement>('[role="tab"]')];

function select(tab: HTMLElement): void {
    const list = tab.closest('[data-duo-tabs]')!;

    for (const other of tabs(list)) {
        const active = other === tab;
        other.setAttribute('aria-selected', String(active));
        other.tabIndex = active ? 0 : -1;
        document.getElementById(other.getAttribute('aria-controls')!)?.toggleAttribute('hidden', !active);
    }

    chosen.set(list.getAttribute('aria-label')!, tab.id);
}

document.addEventListener('click', (event) => {
    const tab = near(event, '[data-duo-tabs] [role="tab"]');
    if (tab) select(tab);
});

document.addEventListener('keydown', (event) => {
    const tab = near(event, '[data-duo-tabs] [role="tab"]');
    if (!tab) return;

    const all = tabs(tab.closest('[data-duo-tabs]')!);
    const forward = rtl(tab) ? 'ArrowLeft' : 'ArrowRight';
    const back = rtl(tab) ? 'ArrowRight' : 'ArrowLeft';
    const at = all.indexOf(tab);
    const to = { [forward]: all[at + 1] ?? all[0], [back]: all[at - 1] ?? all.at(-1), Home: all[0], End: all.at(-1) }[event.key];

    if (to) {
        event.preventDefault();
        select(to);
        to.focus();
    }
});

// The server doesn't know which tab was picked, so pick it again after an update.
afterUpdates(() => {
    for (const list of document.querySelectorAll('[data-duo-tabs]')) {
        const tab = document.getElementById(chosen.get(list.getAttribute('aria-label')!) ?? '');
        if (tab && list.contains(tab)) select(tab);
    }
});
