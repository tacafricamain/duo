// Duo's script. It listens on the whole page, so it also works for whatever Livewire adds later.

import './menu';
import './tabs';
import './tooltip';
import { openDialog, syncDialogs } from './dialog';
import { near } from './dom';
import { markPage, restore } from './page';
import { openPanel } from './panel';
import { raise, showFlashed, snackbar } from './snackbar';

declare global {
    interface Window {
        Duo: { version: string; snackbar: typeof snackbar; open: (id: string) => void };
        Livewire?: { hook: (name: string, run: (context: { el: Element; toEl: Element; skip: () => void }) => void) => void };
    }
}

/** Filled in by scripts/build.mjs. */
declare const DUO_VERSION: string;

window.Duo = {
    // Published assets can be older than the installed package. This is how to tell.
    version: DUO_VERSION,
    snackbar,
    open(id) {
        const dialog = document.getElementById(id);
        if (dialog instanceof HTMLDialogElement) openDialog(dialog);
    },
};

/** The calendar and the searchable select are only downloaded by pages that have one. */
const parts: [selector: string, load: () => Promise<unknown>][] = [
    ['[data-duo-select]', () => import('./select')],
    ['[data-duo-date]', () => import('./date')],
];

/** Someone on a slow connection may tap before the script is there. Then the tap is repeated once it is. */
async function fetchPart([selector, load]: (typeof parts)[number]): Promise<void> {
    let tapped: HTMLElement | null = null;
    const remember = (event: Event): void => { tapped = near(event, `${selector} > button`); };

    document.addEventListener('click', remember);
    await load().finally(() => document.removeEventListener('click', remember));
    (tapped as HTMLElement | null)?.click();
}

function look(): void {
    syncDialogs();

    for (const part of [...parts]) {
        if (document.querySelector(part[0])) {
            parts.splice(parts.indexOf(part), 1);
            void fetchPart(part);
        }
    }
}

function start(): void {
    restore();
    markPage();
    look();
    raise();
    showFlashed();
}

new MutationObserver(look).observe(document, { subtree: true, childList: true, attributeFilter: ['data-duo-shown'] });
document.addEventListener('duo:dialog', raise);
document.addEventListener('livewire:navigated', start);
// Before the new page is drawn, so that a dark page doesn't flash white.
document.addEventListener('livewire:navigating', (event) => (event as CustomEvent<{ onSwap?: (run: () => void) => void }>).detail.onSwap?.(restore));
document.addEventListener('livewire:init', () => {
    // Livewire puts everything back to how the server drew it. These things are up to the person using the page.
    window.Livewire!.hook('morph.updating', ({ el, toEl }) => {
        if (el instanceof HTMLDialogElement || (el instanceof HTMLDetailsElement && el.matches('.duo-accordion'))) toEl.toggleAttribute('open', el.open);
        else if (el === openPanel()) toEl.setAttribute('style', el.getAttribute('style')!);
    });
    window.Livewire!.hook('morph.removing', ({ el, skip }) => { if (el instanceof HTMLElement && 'duoKeep' in el.dataset) skip(); });
});
start();
