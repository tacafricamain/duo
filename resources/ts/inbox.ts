import { afterUpdates, near, reachable, topDialog, wireOf } from './dom';
import { snackbar } from './snackbar';

/** The bell: gets the list when it opens, looks for new ones now and then, and at once if the app broadcasts them. Downloaded by pages that have it. */

const box = (kind: 'poll' | 'echo'): HTMLElement | null => document.querySelector(`[data-duo-${kind}]`);
const check = (element: HTMLElement | null): void => void (element && wireOf(element)?.check());

/** The list is only looked up when someone opens it. That can be before Livewire is there. */
let opened: HTMLDialogElement | null = null;

function fill(): void {
    const sheet = document.querySelector<HTMLDialogElement>('dialog.duo-inbox-sheet[open]');

    if (sheet && sheet !== opened) {
        const wire = wireOf(sheet);
        if (!wire) return;
        void wire.open();
    }

    opened = sheet;
}

document.addEventListener('duo:dialog', fill);
document.addEventListener('livewire:initialized', fill);
fill();

let due = 0;
let timer = 0;

/** Waits until the next time. A page in the background waits until someone looks at it again. */
function plan(): void {
    window.clearTimeout(timer);

    if (box('poll') && !document.hidden) timer = window.setTimeout(look, Math.max(0, due - Date.now()));
}

function restart(): void {
    due = Date.now() + Number(box('poll')?.dataset.duoPoll ?? 0) * 1000;
    plan();
}

function look(): void {
    void reachable().then((ok) => ok && check(box('poll')));
    restart();
}

document.addEventListener('visibilitychange', plan);
document.addEventListener('livewire:navigated', restart);
restart();

let joined: string | undefined;

function join(): void {
    const channel = box('echo')?.dataset.duoEcho;

    if (!channel || channel === joined) return;

    if (!window.Echo) {
        console.warn('Duo: the panel uses broadcasting(), but there is no window.Echo. See Laravel\'s documentation about broadcasting.');

        return;
    }

    joined = channel;
    window.Echo.private(channel).notification((message) => {
        if (message.type !== 'duo') return;

        snackbar(message);
        if (message.stored) check(document.querySelector('.duo-inbox'));
    });
}

// The app's own script, which sets up Echo, may still be on its way.
document.readyState === 'complete' ? join() : window.addEventListener('load', join);
document.addEventListener('livewire:navigated', join);

// A message that is removed takes its button with it. Go on with the next one.
let next: HTMLElement | null | undefined;

document.addEventListener('click', (event) => {
    const item = near(event, '[data-duo-removes]')?.closest('.duo-inbox-item');

    if (item) next = (item.nextElementSibling ?? item.previousElementSibling)?.querySelector<HTMLElement>('[data-duo-removes]') ?? topDialog()?.querySelector<HTMLElement>('[data-duo-close]');
});

afterUpdates(() => {
    if (next?.isConnected && document.activeElement === document.body) next.focus();
    next = null;
});
