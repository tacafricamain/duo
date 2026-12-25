import { afterUpdates, wireOf } from '../dom';
import { checkTabs } from '../tabs';

/**
 * visibleWhen(), hiddenWhen(), disabledWhen() and requiredWhen(), without a request to the server.
 * src/Schemas/Condition.php has the other half. Change them together.
 */

type Rule = [path: string, operator: string, value: string | string[] | null];
type Rules = { visible?: Rule[]; hidden?: Rule[]; disabled?: Rule[]; required?: Rule[]; optional?: string };

const text = (value: unknown): string => value === null || value === undefined || value === false ? '' : value === true ? '1' : typeof value === 'object' ? '' : String(value);
const isNumber = (value: string): boolean => /^\s*[+-]?(\d+\.?\d*|\.\d+)(e[+-]?\d+)?\s*$/i.test(value);

export function isTrue([, operator, value]: Rule, state: unknown): boolean {
    const values = state !== null && typeof state === 'object' ? Object.values(state).map(text) : [text(state)];
    const wanted = value === null ? [] : [value].flat();

    if (operator === 'filled') return values.some((item) => item !== '');
    if (operator === '=') return values.some((item) => wanted.includes(item));
    if (operator === '!=') return !values.some((item) => wanted.includes(item));

    const [is, than] = [values[0] ?? '', wanted[0] ?? ''];
    if (is === '') return false;

    // Dates are text such as 2026-03-14, which sorts as it should.
    const order = isNumber(is) && isNumber(than) ? Number(is) - Number(than) : is < than ? -1 : Number(is > than);

    return { '>': order > 0, '>=': order >= 0, '<': order < 0, '<=': order <= 0 }[operator] ?? false;
}

function apply(element: HTMLElement): void {
    const wire = wireOf(element);
    if (!wire) return;

    const rules = JSON.parse(element.dataset.duoWhen!) as Rules;
    const holds = (all?: Rule[]): boolean => !!all?.every((rule) => isTrue(rule, wire.get(rule[0])));

    if (rules.visible || rules.hidden) element.hidden = (!!rules.visible && !holds(rules.visible)) || holds(rules.hidden);
    // The browser disables everything inside, and leaves alone what is disabled for another reason.
    if (rules.disabled && element instanceof HTMLFieldSetElement) element.disabled = holds(rules.disabled);

    if (rules.required) {
        const required = holds(rules.required);
        const label = element.querySelector('.duo-field > :is(label, legend)');
        const mark = label?.querySelector('.duo-field-optional');
        element.querySelector('[aria-required]')?.setAttribute('aria-required', String(required));

        if (required) mark?.remove();
        else if (label && !mark && rules.optional) label.append(' ', Object.assign(document.createElement('span'), { className: 'duo-field-optional', textContent: rules.optional }));
    }
}

function applyAll(): void {
    document.querySelectorAll<HTMLElement>('[data-duo-when]').forEach(apply);
    checkTabs();
    document.dispatchEvent(new Event('duo:conditions'));
}

// Livewire has the new value by now, because it listens on the field itself.
for (const event of ['input', 'change']) document.addEventListener(event, applyAll);
afterUpdates(applyAll);
