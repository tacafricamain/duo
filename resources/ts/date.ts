import { changed, near, rtl } from './dom';
import { close, isOpenFor, open, openPanel } from './panel';

/**
 * The calendar beside <x-duo::date>. The field itself is the browser's own date field, so typing a date,
 * the order of day and month, and what wire:model receives all stay as they are.
 */

const box = document.createElement('div');
box.className = 'duo-options duo-calendar';
box.popover = 'manual';
box.dataset.duoKeep = '';
box.setAttribute('role', 'dialog');

let field: HTMLInputElement;
let texts: { previous: string; next: string; today: string; clear: string; locale: string; off?: string[] };
let focused: Date;

const two = (number: number): string => String(number).padStart(2, '0');
const iso = (date: Date): string => `${String(date.getFullYear()).padStart(4, '0')}-${two(date.getMonth() + 1)}-${two(date.getDate())}`;
const day = (year: number, month: number, date: number): Date => { const made = new Date(2000, 0, 1); made.setFullYear(year, month, date); return made; };
const parse = (value: string): Date | null => { const [, y, m, d] = value.match(/^(\d{4,})-(\d\d)-(\d\d)/) ?? []; return y ? day(+y, +m! - 1, +d!) : null; };
const allowed = (value: string): boolean => !texts.off?.includes(value.slice(0, 10)) && (!field.min || value >= field.min.slice(0, value.length)) && (!field.max || value <= field.max.slice(0, value.length));
const format = (date: Date, options: Intl.DateTimeFormatOptions): string => new Intl.DateTimeFormat(texts.locale, options).format(date);

/** 1 is Monday, 7 is Sunday. */
function firstWeekday(): number {
    const locale = new Intl.Locale(texts.locale).maximize() as Intl.Locale & { getWeekInfo?: () => { firstDay: number }; weekInfo?: { firstDay: number } };

    return locale.getWeekInfo?.().firstDay ?? locale.weekInfo?.firstDay ?? 1;
}

function element<K extends keyof HTMLElementTagNameMap>(tag: K, className: string, text = '', attributes: Record<string, string> = {}): HTMLElementTagNameMap[K] {
    const made = Object.assign(document.createElement(tag), { className, textContent: text });
    for (const [name, value] of Object.entries(attributes)) made.setAttribute(name, value);
    if (made instanceof HTMLButtonElement) made.type = 'button';

    return made;
}

function arrow(name: string, points: string, months: number): HTMLButtonElement {
    const button = element('button', 'duo-icon-button', '', { 'aria-label': name });
    button.innerHTML = `<svg class="duo-icon duo-turns" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="${points}"/></svg>`;
    button.onclick = () => {
        turn(months);
        box.querySelector<HTMLElement>(`[aria-label="${CSS.escape(name)}"]`)?.focus();
    };

    return button;
}

function month(): HTMLElement[] {
    const [year, shown] = [focused.getFullYear(), focused.getMonth()];
    const first = day(year, shown, 1);
    const start = firstWeekday();
    const offset = (first.getDay() - (start % 7) + 7) % 7;
    const [chosen, today] = [field.value.slice(0, 10), iso(new Date())];
    const table = element('table', '', '', { role: 'grid', 'aria-label': format(first, { month: 'long', year: 'numeric' }) });
    const head = table.createTHead().insertRow();

    for (let index = 0; index < 7; index++) {
        // 1 January 2024 was a Monday.
        const weekday = day(2024, 0, start + index);
        const cell = element('th', '', format(weekday, { weekday: 'narrow' }), { scope: 'col', abbr: format(weekday, { weekday: 'long' }) });
        head.append(cell);
    }

    const body = table.createTBody();

    for (let index = 0; index < 42; index++) {
        const date = day(year, shown, 1 - offset + index);
        if (index % 7 === 0) {
            if (index > 27 && date.getMonth() !== shown) break;
            body.insertRow();
        }

        const value = iso(date);
        const cell = body.rows[body.rows.length - 1]!.insertCell();
        const button = element('button', `duo-day${date.getMonth() === shown ? '' : ' is-outside'}`, String(date.getDate()), { 'data-date': value, 'aria-label': format(date, { dateStyle: 'full' }) });
        button.tabIndex = value === iso(focused) ? 0 : -1;
        button.disabled = !allowed(value);
        if (value === today) button.setAttribute('aria-current', 'date');
        cell.setAttribute('aria-selected', String(value === chosen));
        cell.append(button);
    }

    const bar = element('div', 'duo-calendar-head');
    bar.append(arrow(texts.previous, 'm15 6-6 6 6 6', -1), element('strong', '', format(first, { month: 'long', year: 'numeric' }), { 'aria-live': 'polite' }), arrow(texts.next, 'm9 6 6 6-6 6', 1));

    return [bar, table];
}

function times(): HTMLElement {
    const list = element('div', 'duo-calendar-times');
    // A step of one second is for typing. A list of them would never end.
    const step = Number(field.step) >= 60 ? Math.max(300, Number(field.step)) : 1800;
    const now = field.value.split('T').at(-1)!.slice(0, 5);

    for (let seconds = 0; seconds < 86400; seconds += step) {
        const value = `${two(Math.floor(seconds / 3600))}:${two(Math.floor(seconds / 60) % 60)}`;
        const whole = field.type === 'time' ? value : `${iso(focused)}T${value}`;
        if (!allowed(whole)) continue;
        list.append(element('button', 'duo-chip', format(new Date(2024, 0, 1, 0, 0, seconds), { timeStyle: 'short' }), { 'data-time': value, 'aria-pressed': String(value === now) }));
    }

    return list;
}

function draw(): void {
    const foot = element('div', 'duo-calendar-foot');
    const clear = element('button', 'duo-button is-text', texts.clear);
    clear.onclick = () => set('', true);
    if (!field.required) foot.append(clear);

    if (field.type !== 'time' && allowed(iso(new Date()))) {
        const today = element('button', 'duo-button is-text', texts.today);
        today.onclick = () => choose(iso(new Date()));
        foot.append(today);
    }

    box.replaceChildren(...(field.type === 'time' ? [] : month()), ...(field.type === 'date' ? [] : [times()]), foot);
}

function set(value: string, done: boolean): void {
    field.value = value;
    changed(field);
    if (done) close(true);
}

function choose(date: string): void {
    if (field.type === 'date') return set(date, true);

    // With a time to pick as well, stay open.
    focused = parse(date)!;
    set(`${date}T${field.value.slice(11, 16) || '09:00'}`, false);
    draw();
    box.querySelector<HTMLElement>('[data-time][aria-pressed="true"], [data-time]')?.focus();
}

/** Goes some months on, and stays on the last day if the new month is shorter. */
function turn(months: number): void {
    const last = day(focused.getFullYear(), focused.getMonth() + months + 1, 0);
    focused = day(last.getFullYear(), last.getMonth(), Math.min(focused.getDate(), last.getDate()));
    draw();
}

function show(button: HTMLElement): void {
    const root = button.closest<HTMLElement>('[data-duo-date]')!;
    field = root.querySelector('input')!;
    texts = JSON.parse(root.dataset.duoTexts!);
    focused = parse(field.value) ?? new Date();
    if (field.type !== 'time' && !allowed(iso(focused))) focused = parse(field.min && iso(focused) < field.min ? field.min : field.max) ?? focused;

    (root.closest('dialog') ?? document.body).append(box);
    box.setAttribute('aria-label', button.getAttribute('aria-label')!);
    draw();
    open(box, button);

    const time = box.querySelector<HTMLElement>('[data-time][aria-pressed="true"]');
    const start = time ?? box.querySelector<HTMLElement>('[data-time="09:00"]') ?? box.querySelector<HTMLElement>('[data-time]');
    if (start) start.parentElement!.scrollTop = start.offsetTop - start.parentElement!.offsetTop;
    (field.type === 'time' ? start : box.querySelector<HTMLElement>('.duo-day[tabindex="0"]'))?.focus();
}

document.addEventListener('click', (event) => {
    const button = near(event, '[data-duo-date] > button');

    if (button) isOpenFor(button) ? close(true) : show(button);
    else if (near(event, '.duo-day')) choose(near(event, '.duo-day')!.dataset.date!);
    else if (near(event, '[data-time]')) set((field.type === 'time' ? '' : `${iso(focused)}T`) + near(event, '[data-time]')!.dataset.time!, true);
});

box.addEventListener('keydown', (event) => {
    if (openPanel() !== box || !near(event, '.duo-day')) return;

    const forward = rtl(box) ? -1 : 1;
    const weekday = (focused.getDay() - (firstWeekday() % 7) + 7) % 7;
    const days = { ArrowLeft: -forward, ArrowRight: forward, ArrowUp: -7, ArrowDown: 7, Home: -weekday, End: 6 - weekday }[event.key];

    if (days !== undefined) {
        focused = day(focused.getFullYear(), focused.getMonth(), focused.getDate() + days);
        draw();
    } else if (event.key === 'PageUp' || event.key === 'PageDown') {
        turn((event.key === 'PageUp' ? -1 : 1) * (event.shiftKey ? 12 : 1));
    } else return;

    event.preventDefault();
    box.querySelector<HTMLElement>('.duo-day[tabindex="0"]')?.focus();
});
