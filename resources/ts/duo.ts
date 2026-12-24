// Duo's script. It listens on the whole page, so it also works for whatever Livewire adds later.

import './menu';
import './navigate';
import './tabs';
import './tooltip';
import { openDialog, syncDialogs } from './dialog';
import { near } from './dom';
import { markPage, restore } from './page';
import { listenForErrors } from './errors';
import { openPanel } from './panel';
import { raise, showFlashed, snackbar } from './snackbar';

declare global {
    interface Window {
        /** The script in the head remembers taps with this until Duo's own script is there. */
        duoTap?: { (event: Event): void; on?: EventTarget };
        Duo: { version: string; snackbar: typeof snackbar; open: (id: string) => void };
        Livewire?: {
            hook: (name: string, run: (context: { el: Element; toEl: Element; skip: () => void }) => void) => void;
            navigate: (url: string) => void;
            interceptRequest: (run: (request: {
                onError: (run: (error: { response: Response; preventDefault: () => void }) => void) => void;
                onFailure: (run: () => void) => void;
            }) => void) => void;
        };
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

    // Scripts of the app that wait until they are needed: Asset::js(...)->when('[data-chart]').
    for (const script of document.querySelectorAll<HTMLMetaElement>('meta[name="duo-script"]')) {
        if (document.querySelector(script.dataset.when!)) {
            script.remove();
            void import(new URL(script.content, document.baseURI).href);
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

/** Someone on a slow connection may tap before this script is there. The last tap is repeated, if it was on something only Duo handles. */
function repeatTap(): void {
    const tap = window.duoTap;

    if (!tap) return;

    window.removeEventListener('click', tap, true);
    delete window.duoTap;

    const button = tap.on instanceof Element ? tap.on.closest<HTMLElement>('button[type="button"]') : null;
    const ours = button?.matches('[data-duo-menu] button, [data-duo-open], [data-duo-nav-toggle], [data-duo-theme-set], [data-duo-reveal], .duo-nav-fold, [role="tab"]');

    // Livewire and Alpine may have handled theirs already.
    if (ours && button!.isConnected && ![...button!.attributes].some(({ name }) => /^(wire:|x-on:|@)(click|mouse|pointer)/.test(name))) button!.click();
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
    listenForErrors();
    window.Livewire!.hook('morph.removing', ({ el, skip }) => { if (el instanceof HTMLElement && 'duoKeep' in el.dataset) skip(); });
});
start();
repeatTap();
