import { near } from './dom';
import { close, isOpenFor, open, openPanel } from './panel';

/** <x-duo::menu>, the account menu and the apps launcher: the button is whatever sits beside the menu. */

const items = (menu: Element): HTMLElement[] => [...menu.querySelectorAll<HTMLElement>('.duo-menu-item:not(:disabled), .duo-app-tile')];

function show(button: HTMLElement, focus: 'first' | 'last' = 'first'): void {
    const menu = button.closest('[data-duo-menu]')!.querySelector<HTMLElement>(':scope > [popover]')!;

    open(menu, button);
    items(menu).at(focus === 'first' ? 0 : -1)?.focus();
}

const trigger = (event: Event): HTMLElement | null => {
    const button = near(event, '[data-duo-menu] :is(button, a)');

    return button?.closest('[popover]') ? null : button;
};

document.addEventListener('click', (event) => {
    const button = trigger(event);

    if (button) {
        event.preventDefault();
        isOpenFor(button) ? close(true) : show(button);
    } else if (near(event, '.duo-menu :is(.duo-menu-item, .duo-app-tile)')) {
        close();
    }
});

document.addEventListener('keydown', (event) => {
    const button = trigger(event);

    if (button && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
        event.preventDefault();
        show(button, event.key === 'ArrowDown' ? 'first' : 'last');

        return;
    }

    const menu = openPanel();

    if (!menu?.matches('.duo-menu') || !menu.contains(event.target as Node)) return;

    const all = items(menu);
    const at = all.indexOf(document.activeElement as HTMLElement);
    const step = menu.matches('.duo-apps') ? 3 : 1;
    let to: HTMLElement | undefined;

    if (event.key === 'ArrowDown') to = all[at + step] ?? all[0];
    else if (event.key === 'ArrowUp') to = all[at - step] ?? all.at(-1);
    else if (step > 1 && event.key === 'ArrowRight') to = all[at + 1];
    else if (step > 1 && event.key === 'ArrowLeft') to = all[at - 1];
    else if (event.key === 'Home') to = all[0];
    else if (event.key === 'End') to = all.at(-1);
    else if (event.key.length === 1 && /\S/.test(event.key) && !event.ctrlKey && !event.metaKey) {
        // Typing a letter goes to the next item that starts with it.
        to = [...all.slice(at + 1), ...all.slice(0, at + 1)].find((item) => item.textContent!.trim().toLowerCase().startsWith(event.key.toLowerCase()));
    } else return;

    event.preventDefault();
    to?.focus();
});

// Menus are drawn by the server without these, so that a developer's own button can be the trigger.
document.addEventListener('focusin', (event) => trigger(event)?.setAttribute('aria-haspopup', 'menu'));
