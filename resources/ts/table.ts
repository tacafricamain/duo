import { afterUpdates, copyText, hold, near, wireOf } from './dom';
import { snackbar } from './snackbar';

/** What tables do in the browser: selecting records, saving cells, folding groups, and moving things with the keyboard. */

/** How long a finger has to stay on a record to select it, in milliseconds. */
const LONG = 450;

type Table = HTMLElement;

const tableOf = (element: Element): Table | null => element.closest<Table>('[data-duo-table]');
const find = <T extends HTMLElement = HTMLElement>(table: Table, selector: string): T[] => [...table.querySelectorAll<T>(selector)];

// --- Selecting. The server only hears about it when someone presses a button for what is selected.

interface Selection {
    keys: Set<string>;
    /** Everything that matches the search and the filters, also on other pages. Then the keys are those that aren't selected. */
    all: boolean;
    /** What the search and the filters were. Other ones start a new selection. */
    matches?: string;
    /** The last one that was clicked. Shift and a click selects everything from there. */
    last?: HTMLInputElement;
}

const selections = new WeakMap<Table, Selection>();

function selectionOf(table: Table): Selection {
    if (!selections.has(table)) selections.set(table, { keys: new Set(), all: false });

    return selections.get(table)!;
}

const isSelected = ({ all, keys }: Selection, key: string): boolean => all !== keys.has(key);
const boxes = (table: Table): HTMLInputElement[] => find<HTMLInputElement>(table, 'input[data-duo-pick]:not(:disabled)');
const totalOf = (table: Table): number => Number(table.querySelector<HTMLElement>('[data-duo-total]')?.dataset.duoTotal ?? 0);

function showSelection(table: Table): void {
    const bar = table.querySelector<HTMLElement>('[data-duo-selection]');
    const selection = selectionOf(table);
    const matches = table.querySelector<HTMLElement>('[data-duo-matches]')?.dataset.duoMatches;

    if (matches !== selection.matches) {
        if (selection.matches !== undefined) unselect(selection);
        selection.matches = matches;
    }

    const all = boxes(table);
    all.forEach((box) => { box.checked = isSelected(selection, box.value); });

    const checked = all.filter((box) => box.checked).length;
    find<HTMLInputElement>(table, '[data-duo-pick-page]').forEach((box) => {
        box.checked = checked > 0 && checked === all.length;
        box.indeterminate = checked > 0 && checked < all.length;
        box.disabled = all.length === 0;
    });

    const total = totalOf(table);
    const count = selection.all ? total - selection.keys.size : selection.keys.size;
    table.toggleAttribute('data-duo-picking', count > 0);

    if (!bar) return;

    const text = bar.querySelector<HTMLElement>('[data-duo-picked]')!;
    const everything = bar.querySelector<HTMLElement>('[data-duo-pick-matching]')!;
    const most = Number(table.dataset.duoMost ?? Infinity);
    const number = (value: number): string => value.toLocaleString(document.documentElement.lang || undefined);

    // Someone who used the bar would lose their place on the page.
    if (count === 0 && bar.contains(document.activeElement)) table.querySelector<HTMLElement>('.duo-records-tools :is(input, button)')?.focus();
    bar.hidden = count === 0;
    text.textContent = text.dataset.duoPicked!.replace(':count', number(count));
    everything.textContent = everything.dataset.duoPickMatching!.replace(':count', number(total));
    everything.hidden = selection.all || checked < all.length || total <= selection.keys.size || total > most;
}

function unselect(selection: Selection): void {
    selection.keys.clear();
    selection.all = false;
    delete selection.last;
}

function select(table: Table, picked: HTMLInputElement[], on: boolean): void {
    const selection = selectionOf(table);
    const most = Number(table.dataset.duoMost ?? Infinity);

    for (const { value } of picked) {
        if (isSelected(selection, value) === on) continue;

        if (on && !selection.all && selection.keys.size >= most) {
            snackbar({ message: table.dataset.duoMostText!, tone: 'warning' });
            break;
        }

        on !== selection.all ? selection.keys.add(value) : selection.keys.delete(value);
    }

    showSelection(table);
}

function toggle(box: HTMLInputElement, on: boolean, isRange = false): void {
    const table = tableOf(box)!;
    const selection = selectionOf(table);
    const all = boxes(table);
    const [from, to] = [selection.last ? all.indexOf(selection.last) : -1, all.indexOf(box)];

    select(table, isRange && from >= 0 ? all.slice(Math.min(from, to), Math.max(from, to) + 1) : [box], on);
    selection.last = box;
}

/** Before Livewire hears the click, so that it goes with the same request. */
document.addEventListener('click', (event) => {
    const button = near(event, '[data-duo-bulk] :is(button, a)');
    const table = button && tableOf(button);

    if (!table) return;

    const { all, keys } = selectionOf(table);
    wireOf(table)?.$set(`duoTables.${table.dataset.duoTable}.selected`, { all, keys: [...keys] }, false);
}, true);

window.addEventListener('duo-table-done', (event) => {
    const { table: name } = (event as CustomEvent<{ table: string }>).detail;
    const around = event.target instanceof Element ? event.target : document;

    for (const table of around.querySelectorAll<Table>(`[data-duo-table="${CSS.escape(name)}"]`)) {
        unselect(selectionOf(table));
        showSelection(table);
    }
});

// --- Selecting with a finger: hold a record, and then tap others

let held: { pick: () => void; timer: number; since: number; x: number; y: number } | null = null;
let hasHeld = false;

const letGo = (): void => {
    clearTimeout(held?.timer);
    held = null;
};

const boxIn = (row: Element | null): HTMLInputElement | null => row?.querySelector<HTMLInputElement>('input[data-duo-pick]:not(:disabled)') ?? null;

document.addEventListener('pointerdown', (event) => {
    letGo();
    hasHeld = false;

    const row = event.pointerType === 'touch' ? near(event, 'tr[data-duo-key]') : null;
    const box = boxIn(row);

    if (!row || !box || near(event, 'button:not(.duo-row-link), input, select, label')) return;

    const pick = (): void => {
        letGo();
        hasHeld = true;
        navigator.vibrate?.(10);
        toggle(box, !box.checked);
    };

    held = { pick, timer: window.setTimeout(pick, LONG), since: event.timeStamp, x: event.clientX, y: event.clientY };
});

document.addEventListener('pointermove', (event) => {
    if (held && Math.hypot(event.clientX - held.x, event.clientY - held.y) > 10) letGo();
});
document.addEventListener('pointerup', (event) => {
    // On a slow phone the timer can be later than the finger.
    if (held && event.timeStamp - held.since >= LONG) held.pick();
    letGo();
});
document.addEventListener('pointercancel', letGo);
// The browser's own menu for a link that is held.
document.addEventListener('contextmenu', (event) => { if (held || hasHeld) event.preventDefault(); });

// On the window, so that it always comes before the check for double clicks (actions.ts) on the button that a row can be.
window.addEventListener('click', (event) => {
    const row = near(event, 'tr[data-duo-key]');
    const isFinger = (event as PointerEvent).pointerType === 'touch';

    if (!row || !isFinger || near(event, 'button:not(.duo-row-link), a:not(.duo-row-link), input, select, label')) return;

    const box = boxIn(row);
    const isPicking = box && tableOf(row)!.hasAttribute('data-duo-picking');

    if (!hasHeld && !isPicking) return;

    event.preventDefault();
    event.stopImmediatePropagation();
    if (!hasHeld && box) toggle(box, !box.checked);
    hasHeld = false;
}, true);

// --- Cells that can be changed

type Cell = HTMLInputElement | HTMLSelectElement;

const isTick = (cell: Cell): boolean => cell.type === 'checkbox';
const valueOf = (cell: Cell): string | boolean => (isTick(cell) ? (cell as HTMLInputElement).checked : cell.value);
/** Being saved, or wrong: an update leaves what someone typed. */
const unsaved = new WeakSet<Cell>();

/** Back to what the server last drew. */
function reset(cell: Cell): void {
    if (cell instanceof HTMLSelectElement) cell.value = ([...cell.options].find((option) => option.defaultSelected) ?? cell.options[0])?.value ?? '';
    else if (isTick(cell)) cell.checked = cell.defaultChecked;
    else cell.value = cell.defaultValue;
}

function complain(cell: Cell, error: string | null): void {
    const place = cell.closest('td, th')!;
    let text = place.querySelector<HTMLElement>('.duo-cell-error');

    if (error === null) {
        text?.remove();
        cell.removeAttribute('aria-invalid');
        cell.removeAttribute('aria-describedby');

        return;
    }

    if (!text) {
        text = document.createElement('small');
        text.className = 'duo-cell-error';
        text.id = `duo-wrong-${crypto.getRandomValues(new Uint32Array(1))[0]}`;
        text.setAttribute('role', 'alert');
        // Or the next update takes it away, because the server doesn't know it.
        text.dataset.duoKeep = '';
        place.append(text);
    }

    text.textContent = error;
    cell.setAttribute('aria-invalid', 'true');
    cell.setAttribute('aria-describedby', text.id);
}

async function save(cell: Cell): Promise<void> {
    const table = tableOf(cell)!;
    const key = cell.closest<HTMLElement>('[data-duo-key], [data-duo-details-of]');
    const wire = wireOf(cell);

    if (!key || !wire) return;

    hold(cell, 'aria-invalid', 'aria-describedby', 'aria-busy');
    unsaved.add(cell);
    cell.setAttribute('aria-busy', 'true');

    const value = valueOf(cell);

    try {
        const error = await wire.saveDuoCell(table.dataset.duoTable!, (key.dataset.duoKey ?? key.dataset.duoDetailsOf)!, cell.dataset.duoCell!, value);

        // Someone who has typed on in the meantime is about to save again.
        if (valueOf(cell) !== value) return;

        complain(cell, error);

        if (error === null) {
            unsaved.delete(cell);
        } else if (isTick(cell)) {
            // A switch that says "on" while it isn't would be a lie.
            unsaved.delete(cell);
            reset(cell);
        }
    } catch {
        unsaved.delete(cell);
        reset(cell);
        complain(cell, null);
        snackbar({ message: table.dataset.duoNotSaved!, tone: 'error' });
    } finally {
        cell.removeAttribute('aria-busy');
    }
}

const cellOf = (event: Event): Cell | null => near<Cell>(event, '[data-duo-cell]');

document.addEventListener('input', (event) => {
    const cell = cellOf(event);
    if (cell) unsaved.add(cell);
});

// Enter in a table that is in a form would save that form.
document.addEventListener('keydown', (event) => {
    const input = near<HTMLInputElement>(event, '[data-duo-table] input');
    if (event.key === 'Enter' && !event.isComposing && input?.form?.contains(tableOf(input))) event.preventDefault();
});

document.addEventListener('keydown', (event) => {
    const cell = cellOf(event);

    if (!(cell instanceof HTMLInputElement) || isTick(cell) || event.isComposing) return;

    if (event.key === 'Escape' && cell.value !== cell.defaultValue) {
        event.preventDefault();
        event.stopPropagation();
        unsaved.delete(cell);
        reset(cell);
        complain(cell, null);
    } else if (event.key === 'Enter') {
        // As in a spreadsheet. Leaving the cell saves it.
        event.preventDefault();
        const same = find<Cell>(tableOf(cell)!, `[data-duo-cell="${CSS.escape(cell.dataset.duoCell!)}"]:not(:disabled)`);
        const next = same[same.indexOf(cell) + (event.shiftKey ? -1 : 1)];
        cell.blur();
        next?.focus();
        if (next instanceof HTMLInputElement) next.select();
    }
});

// --- Groups that fold, and more about a record

/** What someone folded or unfolded, by the key of the group. It stays that way on other pages. */
const folds = new WeakMap<Table, Map<string, boolean>>();

function showFolds(table: Table): void {
    for (const section of find(table, '[data-duo-section]')) {
        const isFolded = folds.get(table)?.get(section.dataset.duoSection!);

        if (isFolded === undefined) continue;

        const button = section.querySelector('[data-duo-fold]');
        hold(section, 'data-duo-folded');
        section.toggleAttribute('data-duo-folded', isFolded);
        if (button) hold(button, 'aria-expanded');
        button?.setAttribute('aria-expanded', String(!isFolded));
    }
}

function showDetails(button: HTMLElement): void {
    const row = button.closest('tr')!;
    const details = row.nextElementSibling;
    const isOpen = button.ariaExpanded !== 'true';

    hold(button, 'aria-expanded');
    button.setAttribute('aria-expanded', String(isOpen));
    // On a phone this shows the columns that have no place in the list.
    hold(row, 'data-duo-open');
    row.toggleAttribute('data-duo-open', isOpen);

    if (details instanceof HTMLElement && details.matches('[data-duo-details-of]')) {
        hold(details, 'hidden');
        details.hidden = !isOpen;
    }
}

// --- Moving records and columns with the arrow keys. The mouse and fingers use Livewire's own sorting.

function move(button: HTMLElement, step: number): void {
    const table = tableOf(button)!;
    const item = button.closest<HTMLElement>('[data-duo-moves]')!;
    const all = [...item.parentElement!.querySelectorAll<HTMLElement>(':scope > [data-duo-moves]')];
    const to = all.indexOf(item) + step;
    const other = all[to];

    if (!other) return;

    step > 0 ? other.after(item) : other.before(item);
    button.focus();
    item.scrollIntoView({ block: 'nearest' });

    const status = table.querySelector<HTMLElement>('[data-duo-moved]');
    const name = item.querySelector('.is-primary, .duo-choice-text')?.textContent!.trim() ?? '';
    if (status) status.textContent = status.dataset.duoMoved!.replace(':name', name).replace(':place', String(to + 1)).replace(':total', String(all.length));

    void wireOf(table)?.[button.dataset.duoMove as 'moveDuoRecord'](item.dataset.duoMoves!, to, table.dataset.duoTable!);
}

document.addEventListener('keydown', (event) => {
    const handle = near(event, '[data-duo-move]');
    const step = { ArrowUp: -1, ArrowDown: 1 }[event.key];

    if (!handle || !step) return;

    event.preventDefault();
    move(handle, step);
});

/**
 * Whether someone is dragging something in this list. If it is drawn again meanwhile, for example because the move before
 * is saved now, what they hold jumps back. So the list stays as it is, and is brought up to date after they let go.
 */
function isDragging(list: Element): boolean {
    const isBusy = (): boolean => list.isConnected && list.querySelector(':scope > .sortable-chosen') !== null;

    if (!list.hasAttribute('wire:sort') || !isBusy()) return false;
    if (waiting.has(list)) return true;

    waiting.add(list);
    const look = setInterval(() => {
        if (isBusy()) return;

        clearInterval(look);
        waiting.delete(list);
        const table = tableOf(list);
        if (table) void wireOf(table)?.loadDuoTable(table.dataset.duoTable!);
    }, 100);

    return true;
}

const waiting = new WeakSet<Element>();
const watchDragging = (): void => window.Livewire!.hook('morph.updating', ({ el, skip }) => { if (isDragging(el)) skip(); });
window.Livewire ? watchDragging() : document.addEventListener('livewire:init', watchDragging, { once: true });

// --- Pages

/** The table whose page someone turned with the buttons below it. */
let turned: Table | null = null;

// --- One place for all clicks and changes

document.addEventListener('click', (event) => {
    // A text with a tooltip is above the link of the row.
    if (near(event, 'tr[data-duo-key] [data-duo-tip]') && !near(event, 'a, button, input, select, label')) near(event, 'tr')!.querySelector<HTMLElement>('.duo-row-link')?.click();

    const button = near(event, '[data-duo-table] :is(button, input[data-duo-pick], input[data-duo-pick-page])');

    if (!button) return;

    const table = tableOf(button)!;
    const { dataset } = button;

    if ('duoPick' in dataset) toggle(button as HTMLInputElement, (button as HTMLInputElement).checked, event.shiftKey);
    else if ('duoPickPage' in dataset) select(table, boxes(table), (button as HTMLInputElement).checked);
    else if ('duoUnpick' in dataset) {
        unselect(selectionOf(table));
        showSelection(table);
    } else if ('duoPickMatching' in dataset) {
        Object.assign(selectionOf(table), { all: true, keys: new Set() });
        showSelection(table);
        table.querySelector<HTMLElement>('[data-duo-bulk] :is(button, a)')?.focus();
    } else if ('duoFold' in dataset) {
        const section = button.closest<HTMLElement>('[data-duo-section]')!;
        if (!folds.has(table)) folds.set(table, new Map());
        folds.get(table)!.set(section.dataset.duoSection!, !section.hasAttribute('data-duo-folded'));
        showFolds(table);
    } else if ('duoDetails' in dataset) showDetails(button);
    else if ('duoAbove' in dataset) {
        const above = table.querySelector<HTMLElement>('.duo-records-above')!;
        hold(above, 'data-duo-shown');
        hold(button, 'aria-expanded');
        button.setAttribute('aria-expanded', String(above.toggleAttribute('data-duo-shown')));
    } else if ('duoCopyText' in dataset) {
        void copyText(dataset.duoCopyText!).then(() => snackbar({ message: table.dataset.duoCopied! }));
    } else if (button.closest('.duo-pages')) turned = table;
});

document.addEventListener('change', (event) => {
    const cell = cellOf(event);

    if (cell) void save(cell);
});

/** A table that is too wide can be scrolled, also by someone without a mouse. */
function letScroll(): void {
    for (const wrap of document.querySelectorAll<HTMLElement>('[data-duo-table] .duo-table-wrap')) {
        hold(wrap, 'tabindex');
        wrap.scrollWidth > wrap.clientWidth + 1 ? wrap.setAttribute('tabindex', '0') : wrap.removeAttribute('tabindex');
    }
}

addEventListener('resize', letScroll);

afterUpdates(() => {
    letScroll();

    for (const table of document.querySelectorAll<Table>('[data-duo-table]')) {
        hold(table, 'data-duo-picking');
        showFolds(table);

        if (table.querySelector('[data-duo-selection]')) {
            hold(table.querySelector('[data-duo-selection]')!, 'hidden');
            showSelection(table);
        }

        for (const cell of find<Cell>(table, '[data-duo-cell]')) {
            if (!unsaved.has(cell) && document.activeElement !== cell) reset(cell);
        }
    }

    // The next page starts at the top.
    if (turned?.isConnected && !turned.querySelector('.is-loading') && turned.getBoundingClientRect().top < 0) {
        turned.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    }
    turned = null;
});
