import { topDialog } from './dom';

/** Keys that press a button: ->shortcut('mod+s'). Downloaded by pages that use them. */

/** What Duo\Actions\Shortcut writes. Someone who writes "?" or "+" doesn't think of Shift, so that is a second way to say it. */
function written(event: KeyboardEvent): string[] {
    // With Alt, a Mac types another character.
    const key = event.altKey && /^(Key|Digit)/.test(event.code) ? event.code.replace(/^(Key|Digit)/, '') : event.key === ' ' ? 'space' : event.key;
    const helpers = [...(event.ctrlKey || event.metaKey ? ['mod'] : []), ...(event.altKey ? ['alt'] : [])];
    const name = key.toLowerCase();

    return event.shiftKey
        ? [[...helpers, 'shift', name].join('+'), ...(name.length === 1 && !/[a-z0-9]/.test(name) ? [[...helpers, name].join('+')] : [])]
        : [[...helpers, name].join('+')];
}

const isTyping = (target: EventTarget | null): boolean => target instanceof HTMLElement
    && (target.isContentEditable || target.matches('textarea, select, input:not([type="checkbox"], [type="radio"], [type="button"], [type="submit"])'));

/** A button in a menu that is closed can be used too, as long as the menu itself is there. */
function isThere(button: HTMLButtonElement | HTMLAnchorElement): boolean {
    const shown = button.closest('[popover]')?.closest('[data-duo-menu]')?.querySelector(':scope > :not([popover])') ?? button;

    return shown.checkVisibility() && button.ariaDisabled !== 'true' && !(button instanceof HTMLButtonElement && button.disabled);
}

document.addEventListener('keydown', (event) => {
    if (event.defaultPrevented || event.isComposing || event.getModifierState('AltGraph')) return;

    const isPlain = !event.ctrlKey && !event.metaKey && !event.altKey && !/^F\d+$/.test(event.key);
    if (isPlain && isTyping(event.target)) return;

    const keys = written(event);
    // Whatever is behind a dialog can't be used.
    const button = [...(topDialog() ?? document).querySelectorAll<HTMLButtonElement | HTMLAnchorElement>('[data-duo-keys]')]
        .find((one) => one.dataset.duoKeys!.split(' ').some((shortcut) => keys.includes(shortcut)) && isThere(one));

    if (!button) return;

    event.preventDefault();
    if (!event.repeat) button.click();
});
