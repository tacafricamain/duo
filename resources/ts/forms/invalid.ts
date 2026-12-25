import { afterUpdates } from '../dom';
import { openTab } from '../tabs';
import { openStep } from './wizard';

/** After a save that failed: goes to the first field with an error, and opens whatever it is in. */

let form: Element | null = null;

function reveal(field: Element): void {
    for (let around = field.parentElement; around; around = around.parentElement) {
        if (around instanceof HTMLDetailsElement) around.open = true;

        if (around.role === 'tabpanel' && around.hidden) {
            const tab = document.querySelector<HTMLElement>(`[role="tab"][aria-controls="${CSS.escape(around.id)}"]`);
            if (tab) openTab(tab);
        }

        if (around.dataset.duoStepPanel && around.hidden) openStep(around.closest<HTMLElement>('[data-duo-wizard]')!, around.dataset.duoStepPanel, false);
    }
}

function goToError(): void {
    const field = [...form?.querySelectorAll<HTMLElement>('[aria-invalid="true"], fieldset:has(> .duo-field-error)') ?? []]
        // Not on the screen because of a condition.
        .find((invalid) => !invalid.closest('[data-duo-when][hidden]'));

    form = null;
    if (!field) return;

    reveal(field);
    // The searchable select has a button in front of the real field, and a list of options starts with its first.
    const control = field.matches('[data-duo-select] > select') ? field.parentElement!.querySelector<HTMLElement>('.duo-combo-button')
        : field.matches('fieldset') ? field.querySelector<HTMLElement>('input:not(:disabled)') : field;
    control?.focus({ preventScroll: true });
    control?.scrollIntoView({ block: 'center' });
}

document.addEventListener('duo-invalid', (event) => {
    form = document.getElementById((event as CustomEvent<{ form: string }>).detail.form) ?? event.target as Element;
    // Livewire tells this first, and puts the errors on the page after that.
    setTimeout(() => form && goToError(), 100);
});

afterUpdates(() => { if (form?.querySelector('.duo-field-error')) goToError(); });
