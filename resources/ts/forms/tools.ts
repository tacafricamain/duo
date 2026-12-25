import { afterUpdates, changed, hold, near, plain } from '../dom';
import { snackbar } from '../snackbar';

/** Small helpers in fields: copying, counting letters, and long lists of checkboxes. */

// --- Copying

async function copy(button: HTMLElement): Promise<void> {
    const field = document.getElementById(button.getAttribute('aria-controls')!) as HTMLInputElement;

    try {
        await navigator.clipboard.writeText(field.value);
    } catch {
        // Without https there is no clipboard, but this still works.
        field.select();
        document.execCommand('copy');
        button.focus();
    }

    snackbar({ message: button.dataset.duoCopy! });
}

// --- Counting

const count = (counter: HTMLElement): void => {
    const field = document.getElementById(counter.dataset.duoCount!) as HTMLInputElement | null;
    // As PHP counts them. An emoji is two for JavaScript.
    const length = [...field?.value ?? ''].length;
    counter.textContent = counter.dataset.duoMax ? `${length} / ${counter.dataset.duoMax}` : String(length);
};

const countAll = (): void => document.querySelectorAll<HTMLElement>('[data-duo-count]').forEach(count);

// --- A text field that grows with its text, for browsers that don't do that themselves

const grows = CSS.supports('field-sizing', 'content');

function grow(field: HTMLElement): void {
    field.style.height = 'auto';
    field.style.height = `${field.scrollHeight}px`;
    hold(field, 'style');
}

// --- Lists of checkboxes

const list = (inside: HTMLElement): HTMLElement => inside.closest<HTMLElement>('fieldset')!;
const boxes = (inside: HTMLElement): HTMLInputElement[] => [...list(inside).querySelectorAll<HTMLInputElement>('[data-duo-option]:not([hidden]) input:not(:disabled)')];

function filter(search: HTMLInputElement): void {
    const term = plain(search.value.trim());
    let found = 0;

    for (const option of list(search).querySelectorAll<HTMLElement>('[data-duo-option]')) {
        option.hidden = !plain(option.textContent!).includes(term);
        hold(option, 'hidden');
        found += option.hidden ? 0 : 1;
    }

    const none = list(search).querySelector<HTMLElement>('[data-duo-choices-none]')!;
    none.textContent = found ? '' : none.dataset.duoText!;
    markAll();
}

/** The button says what it will do. */
function markAll(): void {
    for (const button of document.querySelectorAll<HTMLElement>('[data-duo-choices-all]')) {
        const all = boxes(button);
        const [select, clear] = JSON.parse(button.dataset.duoText!) as [string, string];
        const text = all.length && all.every((box) => box.checked) ? clear : select;
        if (button.textContent !== text) button.textContent = text;
    }
}

function tickAll(button: HTMLElement): void {
    const all = boxes(button);
    const to = !all.every((box) => box.checked);

    for (const box of all.filter((box) => box.checked !== to)) {
        box.checked = to;
        changed(box);
    }

    markAll();
}

// ---

document.addEventListener('click', (event) => {
    const button = near(event, '[data-duo-copy], [data-duo-choices-all]');

    if (button) 'duoCopy' in button.dataset ? void copy(button) : tickAll(button);
});

document.addEventListener('input', (event) => {
    countAll();

    const search = near<HTMLInputElement>(event, '[data-duo-choices-search]');
    if (search) filter(search);

    const field = grows ? null : near(event, 'textarea.duo-input');
    if (field) grow(field);
});

document.addEventListener('change', markAll);

// Looking for something isn't sending the form.
document.addEventListener('keydown', (event) => { if (event.key === 'Enter' && near(event, '[data-duo-choices-search]')) event.preventDefault(); });

afterUpdates(() => {
    countAll();
    markAll();
    document.querySelectorAll<HTMLInputElement>('[data-duo-choices-search]').forEach((search) => { if (search.value) filter(search); });
    if (!grows) document.querySelectorAll<HTMLElement>('textarea.duo-input').forEach(grow);
});
