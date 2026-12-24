import { afterUpdates, near } from './dom';

/** Things that belong to the page as a whole: theme, navigation, and small helpers in fields. */

const root = document.documentElement;
const wide = matchMedia('(min-width: 64rem)');

function save(key: string, value: string | null): void {
    try {
        value === null ? localStorage.removeItem(key) : localStorage.setItem(key, value);
    } catch {
        // Storage can be blocked. The choice then lasts until the next page.
    }
}

/** The same as the small script in <x-duo::head>. Livewire resets <html> when it moves to another page. */
export function restore(): void {
    try {
        for (const [key, name] of [['duo-theme', 'duoTheme'], ['duo-nav', 'duoNav']] as const) {
            const value = localStorage.getItem(key);
            if (value && !(name === 'duoTheme' && 'duoForced' in root.dataset)) root.dataset[name] = value;
        }

        restoreFolds();
    } catch {
        // See above.
    }
}

/** Groups of the navigation that someone folded or unfolded. The one with the current page is always open. */
function restoreFolds(): void {
    for (const fold of document.querySelectorAll<HTMLElement>('.duo-nav-fold')) {
        const saved = localStorage.getItem(fold.id);
        if (saved) fold.setAttribute('aria-expanded', String(saved === 'open' || !!fold.nextElementSibling!.querySelector('[aria-current]')));
    }
}

// --- Theme

function markTheme(): void {
    for (const button of document.querySelectorAll<HTMLElement>('[data-duo-theme-set]')) {
        button.setAttribute('aria-pressed', String(button.dataset.duoThemeSet === root.dataset.duoTheme));
    }
}

// --- Navigation: a drawer on narrow screens, a column that shrinks to icons on wide ones

const toggle = (): HTMLElement | null => document.querySelector('[data-duo-nav-toggle]');
const expanded = (): boolean => (wide.matches ? root.dataset.duoNav !== 'rail' : 'duoDrawer' in root.dataset);

function drawer(open: boolean): void {
    if (open === 'duoDrawer' in root.dataset) return;

    open ? (root.dataset.duoDrawer = '') : delete root.dataset.duoDrawer;
    document.querySelectorAll('.duo-main, .duo-topbar, .duo-bottom-bar').forEach((part) => part.toggleAttribute('inert', open));
    (open ? document.querySelector<HTMLElement>('.duo-nav-close') : toggle())?.focus();
    markNav();
}

const markNav = (): void => toggle()?.setAttribute('aria-expanded', String(expanded()));

wide.addEventListener('change', () => { drawer(false); markNav(); });
document.addEventListener('keydown', (event) => { if (event.key === 'Escape') drawer(false); });

export function markPage(): void {
    markTheme();
    markNav();
}

document.addEventListener('click', (event) => {
    const theme = near(event, '[data-duo-theme-set]')?.dataset.duoThemeSet;

    if (theme) {
        root.dataset.duoTheme = theme;
        save('duo-theme', theme);
        markTheme();
    }

    if (near(event, '[data-duo-nav-toggle]')) {
        if (wide.matches) {
            expanded() ? (root.dataset.duoNav = 'rail') : delete root.dataset.duoNav;
            save('duo-nav', root.dataset.duoNav ?? null);
            markNav();
        } else {
            drawer(true);
        }
    } else if (near(event, '[data-duo-nav-close], .duo-nav-item')) {
        drawer(false);
    }

    const fold = near(event, '.duo-nav-fold');

    if (fold) {
        const open = fold.getAttribute('aria-expanded') !== 'true';
        fold.setAttribute('aria-expanded', String(open));
        save(fold.id, open ? 'open' : 'folded');
    }

    const reveal = near(event, '[data-duo-reveal]');

    if (reveal) {
        const field = document.getElementById(reveal.getAttribute('aria-controls')!) as HTMLInputElement;
        field.type = field.type === 'password' ? 'text' : 'password';
        reveal.setAttribute('aria-pressed', String(field.type === 'text'));
    }

    const clear = near(event, '[data-duo-clear]');

    if (clear) {
        const field = clear.parentElement!.querySelector('input')!;
        field.value = '';
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));
        field.focus();
    }
});

const markClear = (field: HTMLInputElement): void => void field.parentElement!.querySelector('[data-duo-clear]')!.toggleAttribute('hidden', field.value === '');

document.addEventListener('input', (event) => {
    const field = near<HTMLInputElement>(event, '.duo-search input');
    if (field) markClear(field);
});

afterUpdates(() => document.querySelectorAll<HTMLInputElement>('.duo-search input').forEach(markClear));
