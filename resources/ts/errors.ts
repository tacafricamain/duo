import { reachable } from './dom';
import { snackbar } from './snackbar';

/**
 * Says so when a click fails, instead of showing the server's error page in a frame. A panel asks for this with
 * data-duo-errors on the <body>, which holds the texts. A text that is null says nothing.
 */

type Texts = Record<string, string | null | undefined>;

const texts = (): Texts | null => document.body.dataset.duoErrors ? JSON.parse(document.body.dataset.duoErrors) as Texts : null;

function say(message: string | null | undefined, action?: { label: string; run: () => void }): void {
    if (message) snackbar({ message, tone: 'error', seconds: action ? 60 : 10, action });
}

let wasOffline = false;

function offline(): void {
    wasOffline = true;
    say(texts()?.offline);
}

document.addEventListener('duo:offline', offline);
window.addEventListener('offline', () => void reachable().then((ok) => ok || offline()));
window.addEventListener('online', () => {
    const message = texts()?.online;
    if (wasOffline && message) snackbar({ message, tone: 'success' });
    wasOffline = false;
});

export function listenForErrors(): void {
    window.Livewire!.interceptRequest(({ onError, onFailure }) => {
        onError(({ response, preventDefault }) => {
            const all = texts();
            if (!all) return;

            preventDefault();
            const reload = { label: all.reload ?? 'Reload', run: () => location.reload() };
            const status = String(response.status);
            say(status in all ? all[status] : all.other, status === '419' ? reload : undefined);
        });

        onFailure(() => {
            const all = texts();
            if (all) navigator.onLine ? say(all.other) : offline();
        });
    });
}
