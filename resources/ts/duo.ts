// Duo's script. It listens on the whole page, so it also works for whatever Livewire adds later.

import './menu';
import './navigate';
import './tabs';
import './tooltip';
import { openDialog, syncDialogs } from './dialog';
import { keepHeld, near } from './dom';
import { markPage, restore } from './page';
import { listenForErrors } from './errors';
import { openPanel } from './panel';
import { raise, showFlashed, snackbar, type Snackbar } from './snackbar';

declare global {
    /** What Livewire calls $wire. */
    interface Wire {
        get: (path: string) => unknown;
        $refresh: () => Promise<unknown>;
        findDuoOptions: (schema: string, token: string, search: string) => Promise<[value: string, label: string][] | null>;
        checkDuoStep: (schema: string, token: string, step: string) => Promise<boolean | null>;
        undoDuoDelete: (token: string) => Promise<unknown>;
        $set: (path: string, value: unknown, now?: boolean) => Promise<unknown>;
        /** Gives what is wrong with the new value, or null. */
        saveDuoCell: (table: string, key: string, column: string, value: string | boolean) => Promise<string | null>;
        loadDuoTable: (table: string) => Promise<unknown>;
        moveDuoRecord: (key: string, position: number, table: string) => Promise<unknown>;
        moveDuoColumn: (column: string, position: number, table: string) => Promise<unknown>;
        check: () => Promise<unknown>;
        open: () => Promise<unknown>;
    }

    interface Window {
        /** The script in the head remembers taps with this until Duo's own script is there. */
        duoTap?: { (event: Event): void; on?: EventTarget };
        Duo: { version: string; snackbar: typeof snackbar; open: (id: string) => void };
        Livewire?: {
            hook: (name: string, run: (context: { el: Element; toEl: Element; skip: () => void }) => void) => void;
            navigate: (url: string) => void;
            find: (id: string) => Wire | undefined;
            interceptRequest: (run: (request: {
                onRedirect: (run: () => void) => void;
                onError: (run: (error: { response: Response; preventDefault: () => void }) => void) => void;
                onFailure: (run: () => void) => void;
            }) => void) => void;
        };
        /** Laravel Echo, if the app uses broadcasting. */
        Echo?: { private: (channel: string) => { notification: (run: (message: Snackbar & { type: string; stored?: boolean }) => void) => void } };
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

/** Only downloaded by pages that need them. The buttons are what someone may tap before the script is there. */
const parts: [selector: string, buttons: string, load: () => Promise<unknown>][] = [
    ['[data-duo-select]', '[data-duo-select] > button', () => import('./select')],
    ['[data-duo-date]', '[data-duo-date] > button', () => import('./date')],
    [
        '[data-duo-schema], [data-duo-when], [data-duo-wizard], [data-duo-leave], [data-duo-copy], [data-duo-count], [data-duo-choices-search], [data-duo-choices-all], textarea.duo-input',
        '[data-duo-step] button, [data-duo-step-next], [data-duo-copy], [data-duo-choices-all]',
        () => import('./forms'),
    ],
    ['[data-duo-action], [data-duo-event], dialog[id^="duo-dialog-"]', '[data-duo-event]', () => import('./actions')],
    ['[data-duo-table]', '[data-duo-table] :is([data-duo-fold], [data-duo-details], [data-duo-above], [data-duo-copy-text])', () => import('./table')],
    ['[data-duo-keys]', '', () => import('./keys')],
    ['.duo-inbox', '', () => import('./inbox')],
];

/** Someone on a slow connection may tap before the script is there. Then the tap is repeated once it is. */
async function fetchPart([, buttons, load]: (typeof parts)[number]): Promise<void> {
    let tapped: HTMLElement | null = null;
    const remember = (event: Event): void => { tapped = buttons ? near(event, buttons) : null; };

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
    const ours = button?.matches('[data-duo-menu] button, [data-duo-open], [data-duo-nav-toggle], [data-duo-theme-set], [data-duo-reveal], .duo-nav-fold, [data-duo-event], [role="tab"]');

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
        keepHeld(el, toEl);
        if (el instanceof HTMLDialogElement || (el instanceof HTMLDetailsElement && el.matches('.duo-accordion, .duo-section'))) toEl.toggleAttribute('open', el.open);
        if (el instanceof HTMLDialogElement) toEl.toggleAttribute('data-duo-under', el.hasAttribute('data-duo-under'));
        if (el === openPanel()) toEl.setAttribute('style', el.getAttribute('style')!);
    });
    listenForErrors();
    window.Livewire!.hook('morph.removing', ({ el, skip }) => { if (el instanceof HTMLElement && 'duoKeep' in el.dataset) skip(); });
});
start();
repeatTap();
