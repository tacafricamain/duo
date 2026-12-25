import { afterUpdates, hold, near, wireOf } from '../dom';

/** Steps of a long form. All of them are on the page. The server checks a step before the next one opens. */

type Settings = { schema: string; token: string; skippable: boolean; count: string };

const open = new WeakMap<Element, { current: string; reached: Set<string> }>();
const settings = (wizard: HTMLElement): Settings => JSON.parse(wizard.dataset.duoWizard!) as Settings;
const steps = (wizard: Element): HTMLElement[] => [...wizard.querySelectorAll<HTMLElement>('[data-duo-step]')].filter((step) => !step.hidden);

function stateOf(wizard: Element): { current: string; reached: Set<string> } {
    const first = steps(wizard)[0]?.dataset.duoStep ?? '';
    if (!open.has(wizard)) open.set(wizard, { current: first, reached: new Set([first]) });

    const state = open.get(wizard)!;
    // A condition can hide the step that is open.
    if (!steps(wizard).some((step) => step.dataset.duoStep === state.current)) state.current = first;

    return state;
}

function draw(wizard: HTMLElement): void {
    const all = steps(wizard);
    const { current, reached } = stateOf(wizard);
    const at = all.findIndex((step) => step.dataset.duoStep === current);
    const { skippable, count } = settings(wizard);

    all.forEach((step, index) => {
        const button = step.querySelector('button')!;
        index === at ? step.setAttribute('aria-current', 'step') : step.removeAttribute('aria-current');
        step.classList.toggle('is-done', index !== at && reached.has(step.dataset.duoStep!));
        button.disabled = !skippable && !reached.has(step.dataset.duoStep!);
        hold(step, 'aria-current', 'class');
        hold(button, 'disabled');
    });

    for (const panel of wizard.querySelectorAll<HTMLElement>('[data-duo-step-panel]')) {
        panel.hidden = panel.dataset.duoStepPanel !== current;
        hold(panel, 'hidden');
    }

    const show = (name: string, shown: boolean): void => {
        const button = wizard.querySelector<HTMLElement>(`[data-duo-step-${name}]`);
        if (!button) return;
        button.hidden = !shown;
        hold(button, 'hidden');
    };

    show('back', at > 0);
    show('next', at < all.length - 1);
    show('submit', at === all.length - 1);

    const status = wizard.querySelector('[data-duo-step-count]')!;
    const words = count.replace(':number', String(at + 1)).replace(':count', String(all.length));
    if (status.textContent !== words) status.textContent = words;
}

export function openStep(wizard: HTMLElement, token: string, focus = true): void {
    const state = stateOf(wizard);
    state.current = token;
    state.reached.add(token);
    draw(wizard);
    // On a phone the steps are wider than the screen.
    wizard.querySelector('[data-duo-step][aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center' });

    if (focus) {
        const panel = wizard.querySelector<HTMLElement>(`[data-duo-step-panel="${CSS.escape(token)}"]`);
        panel?.focus({ preventScroll: true });
        wizard.scrollIntoView({ block: 'nearest' });
        if (wizard.getBoundingClientRect().top < 0) wizard.scrollIntoView();
    }
}

/** Goes to the next step, or to a later one, if the server has nothing against this one. */
async function forward(wizard: HTMLElement, to?: string): Promise<void> {
    const button = wizard.querySelector('[data-duo-step-next]')!;
    if (button.getAttribute('aria-busy') === 'true') return;

    const { schema, token } = settings(wizard);
    const { current } = stateOf(wizard);
    button.setAttribute('aria-busy', 'true');

    try {
        if (await wireOf(wizard)?.checkDuoStep(schema, token, current) !== true) return;
    } finally {
        button.removeAttribute('aria-busy');
    }

    // Someone may have gone back in the meantime.
    if (stateOf(wizard).current !== current) return;

    const { reached } = stateOf(wizard);
    const tokens = steps(wizard).map((step) => step.dataset.duoStep!);
    const later = tokens.slice(tokens.indexOf(current) + 1);
    // Never past a step that has only just appeared.
    const target = later.find((step) => step === to || !reached.has(step)) ?? later[0];
    if (target) openStep(wizard, target);
}

/** One of the buttons at the top, or "Change" in a summary. */
function pick(wizard: HTMLElement, step: string): void {
    const tokens = steps(wizard).map((other) => other.dataset.duoStep!);
    const isLater = tokens.indexOf(step) > tokens.indexOf(stateOf(wizard).current);

    if (isLater && !settings(wizard).skippable) return void forward(wizard, step);

    openStep(wizard, step);
    // A summary has to know what was filled in.
    if (isLater) void wireOf(wizard)?.$refresh();
}

document.addEventListener('click', (event) => {
    const wizard = near(event, '[data-duo-wizard]');
    if (!wizard) return;

    const step = near(event, '[data-duo-step] button')?.parentElement!.dataset.duoStep ?? near(event, '[data-duo-step-to]')?.dataset.duoStepTo;

    if (step) pick(wizard, step);
    else if (near(event, '[data-duo-step-next]')) void forward(wizard);
    else if (near(event, '[data-duo-step-back]')) {
        const all = steps(wizard);
        openStep(wizard, all[Math.max(0, all.findIndex((other) => other.dataset.duoStep === stateOf(wizard).current) - 1)]!.dataset.duoStep!);
    }
});

// Enter in a field sends the whole form. Before the last step it means "next".
document.addEventListener('submit', (event) => {
    const wizard = (event.target as Element).querySelector<HTMLElement>('[data-duo-wizard]');

    if (wizard?.querySelector<HTMLElement>('[data-duo-step-next]')?.hidden === false) {
        event.preventDefault();
        event.stopImmediatePropagation();
        void forward(wizard);
    }
}, true);

const drawAll = (): void => document.querySelectorAll<HTMLElement>('[data-duo-wizard]').forEach(draw);

document.addEventListener('duo:conditions', drawAll);
afterUpdates(drawAll);
