import { afterUpdates, changed, near, plain, wireOf } from './dom';
import { close, isOpenFor, open, openPanel } from './panel';

/**
 * <x-duo::select searchable> and <x-duo::select multiple>. A real <select> underneath holds the value,
 * so forms, wire:model and validation work as they would with a plain one.
 */

const BATCH = 100;

const box = document.createElement('div');
box.className = 'duo-options';
box.popover = 'manual';
box.dataset.duoKeep = '';
const search = Object.assign(document.createElement('input'), { className: 'duo-input', type: 'text', autocomplete: 'off', spellcheck: false });
const list = Object.assign(document.createElement('ul'), { id: 'duo-options', tabIndex: -1 });
list.setAttribute('role', 'listbox');
const none = document.createElement('p');
none.setAttribute('role', 'status');
search.setAttribute('role', 'combobox');
search.setAttribute('aria-autocomplete', 'list');
search.setAttribute('aria-expanded', 'true');
search.setAttribute('aria-controls', list.id);
box.append(search, list, none);

let root: HTMLElement;
let field: HTMLSelectElement;
let matches: HTMLOptionElement[] = [];
let current = -1;

const choices = (select: HTMLSelectElement): HTMLOptionElement[] => [...select.options].filter((option) => option.value !== '');

function filter(): void {
    if (root.dataset.duoRemote) return ask();

    const term = plain(search.value.trim());
    offer(choices(field).filter((option) => plain(option.text).includes(term)));
}

function offer(options: HTMLOptionElement[], otherwise = texts().none): void {
    matches = options;
    list.replaceChildren();
    grow();
    none.textContent = matches.length ? '' : otherwise;
    none.hidden = matches.length > 0;
    list.hidden = matches.length === 0;
    move(Math.max(0, search.value.trim() ? 0 : matches.findIndex((option) => option.selected)));
}

const texts = (): { none: string; search: string; loading: string } => JSON.parse(root.dataset.duoTexts!);

// --- Options that the server looks for

let asked = 0;
let waiting: ReturnType<typeof setTimeout>;

function ask(): void {
    const mine = ++asked;
    const from = field;
    const { schema, token } = JSON.parse(root.dataset.duoRemote!) as { schema: string; token: string };
    const term = search.value.trim();
    clearTimeout(waiting);
    // What was found before stays until there is something better.
    if (!matches.length) offer([], texts().loading);

    waiting = setTimeout(async () => {
        const found = await wireOf(from)?.findDuoOptions(schema, token, term).catch(() => null) ?? [];

        // Someone typed on, or opened another select.
        if (mine === asked && from === field && openPanel() === box) offer(found.map(([value, text]) => choices(field).find((option) => option.value === value) ?? new Option(text, value)));
    }, term ? 250 : 0);
}

/** Long lists are drawn a part at a time, as they are scrolled. */
function grow(upTo = 0): void {
    while (list.childElementCount < matches.length && (list.childElementCount === 0 || list.childElementCount <= upTo)) {
        const from = list.childElementCount;

        list.append(...matches.slice(from, from + BATCH).map((option, index) => {
            const item = document.createElement('li');
            item.id = `duo-option-${from + index}`;
            item.className = 'duo-option';
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', String(option.selected));
            if (option.disabled) item.setAttribute('aria-disabled', 'true');
            item.textContent = option.text;

            return item;
        }));
    }
}

function move(to: number): void {
    if (!matches.length) {
        current = -1;

        return search.removeAttribute('aria-activedescendant');
    }

    list.children[current]?.classList.remove('is-current');
    current = Math.max(0, Math.min(to, matches.length - 1));
    grow(current);

    const item = list.children[current]!;
    item.classList.add('is-current');
    item.scrollIntoView({ block: 'nearest' });
    for (const holder of [search, list]) holder.setAttribute('aria-activedescendant', item.id);
}

function pick(index: number): void {
    const option = matches[index];
    if (!option || option.disabled) return;

    // The server found this one, and the real <select> doesn't have it yet.
    if (!option.isConnected) field.append(option);

    if (field.multiple) {
        option.selected = !option.selected;
        list.children[index]?.setAttribute('aria-selected', String(option.selected));
        move(index);
    } else {
        field.value = option.value;
        close(true);
    }

    changed(field);
}

function show(button: HTMLElement): void {
    root = button.closest<HTMLElement>('[data-duo-select]')!;
    field = root.querySelector('select')!;
    // A dialog makes everything outside it unusable, and screen readers skip what is outside the parts of the page.
    (root.closest('dialog, main') ?? document.body).append(box);

    const searchable = 'duoSearchable' in root.dataset;
    const label = document.getElementById(`${field.id}-button-label`)?.textContent?.trim() ?? texts().search;
    search.hidden = !searchable;
    search.value = '';
    search.placeholder = texts().search;
    search.setAttribute('aria-label', label);
    list.setAttribute('aria-label', label);
    list.toggleAttribute('aria-multiselectable', field.multiple);
    if (field.multiple) list.setAttribute('aria-multiselectable', 'true');

    matches = [];
    open(box, button, true);
    filter();
    (searchable ? search : list).focus();
}

/** Writes the chosen names on the button. */
function label(select: HTMLSelectElement): void {
    const button = select.parentElement!.querySelector<HTMLButtonElement>('.duo-combo-button')!;
    const names = choices(select).filter((option) => option.selected).map((option) => option.text);

    if (button.disabled !== select.disabled) button.disabled = select.disabled;
    button.classList.toggle('is-placeholder', names.length === 0);
    button.replaceChildren(...(names.length === 0 ? [button.dataset.duoPlaceholder!]
        : !select.multiple ? names
            : names.map((name) => Object.assign(document.createElement('span'), { className: 'duo-chip is-sm duo-tone-primary', textContent: name }))));
}

const labelAll = (): void => document.querySelectorAll<HTMLSelectElement>('[data-duo-select] > select').forEach(label);

document.addEventListener('click', (event) => {
    const button = near(event, '.duo-combo-button');

    if (button) isOpenFor(button) ? close(true) : show(button);
    else if (near(event, '.duo-option') && box.contains(event.target as Node)) pick([...list.children].indexOf(near(event, '.duo-option')!));
});

document.addEventListener('keydown', (event) => {
    const button = near(event, '.duo-combo-button');

    if (button && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
        event.preventDefault();
        show(button);

        return;
    }

    if (openPanel() !== box || !box.contains(event.target as Node)) return;

    const to = { ArrowDown: current + 1, ArrowUp: current - 1, PageDown: current + 8, PageUp: current - 8 }[event.key];

    if (to !== undefined) move(to);
    else if (event.key === 'Enter' || (event.key === ' ' && event.target === list)) pick(current);
    else if (event.key === 'Tab') return close(true);
    else return;

    event.preventDefault();
});

document.addEventListener('change', (event) => { if (event.target instanceof HTMLSelectElement && event.target.closest('[data-duo-select]')) label(event.target); });
document.addEventListener('reset', () => setTimeout(labelAll));
search.addEventListener('input', (event) => { event.stopPropagation(); filter(); });
search.addEventListener('change', (event) => event.stopPropagation());
list.addEventListener('scroll', () => { if (list.scrollTop + list.clientHeight * 2 > list.scrollHeight) grow(list.childElementCount); });

afterUpdates(labelAll);
