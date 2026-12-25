import { afterUpdates, hold, near, rtl } from './dom';

/** <x-duo::tabs panels>: switches panels on the page. Tabs that are links need no script. */

const chosen = new Map<string, string>();
const tabs = (list: Element): HTMLElement[] => [...list.querySelectorAll<HTMLElement>('[role="tab"]')].filter((tab) => !tab.hidden);
const name = (list: Element): string => list.id || list.getAttribute('aria-label')!;

export function openTab(tab: HTMLElement): void {
    const list = tab.closest<HTMLElement>('[data-duo-tabs]')!;

    for (const other of list.querySelectorAll<HTMLElement>('[role="tab"]')) {
        const active = other === tab;
        const panel = document.getElementById(other.getAttribute('aria-controls')!);
        other.setAttribute('aria-selected', String(active));
        other.tabIndex = active ? 0 : -1;
        hold(other, 'aria-selected', 'tabindex');

        if (panel) {
            panel.hidden = !active;
            hold(panel, 'hidden');
        }
    }

    chosen.set(name(list), tab.id);
    tab.scrollIntoView({ block: 'nearest', inline: 'nearest' });
}

/** Keeps the open tab in the address, so that it is still open after a reload. */
function remember(tab: HTMLElement): void {
    const query = tab.closest<HTMLElement>('[data-duo-tabs]')!.dataset.duoQuery;
    if (!query) return;

    const url = new URL(location.href);
    url.searchParams.set(query, tab.dataset.duoName!);
    history.replaceState(history.state, '', url);
}

/** Picks a tab again if the open one was replaced, or if a condition has just hidden it. */
export function checkTabs(): void {
    for (const list of document.querySelectorAll('[data-duo-tabs]')) {
        const all = tabs(list);
        const known = all.find((tab) => tab.id === chosen.get(name(list)));
        const open = all.find((tab) => tab.getAttribute('aria-selected') === 'true');
        const tab = known ?? open ?? all[0];
        if (tab && tab !== open) openTab(tab);
    }
}

document.addEventListener('click', (event) => {
    const tab = near(event, '[data-duo-tabs] [role="tab"]');

    if (tab) {
        openTab(tab);
        remember(tab);
    }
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
        openTab(to);
        remember(to);
        to.focus();
    }
});

afterUpdates(checkTabs);
