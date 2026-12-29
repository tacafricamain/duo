import { reachable } from './dom';

/**
 * Links within a panel change the page without reloading it. A panel asks for this with data-duo-spa on the
 * <body>, which holds its address. So it works for every link, not only for those with wire:navigate.
 */

/** Whether an address is one of the exceptions, in which * stands for anything. */
function isException(path: string): boolean {
    const patterns = JSON.parse(document.body.dataset.duoSpaExcept ?? '[]') as string[];

    return patterns.some((pattern) => new RegExp(`^${pattern.split('*').map((part) => part.replace(/[.+?^${}()|[\]\\]/g, '\\$&')).join('.*')}$`).test(path));
}

document.addEventListener('click', (event) => {
    const base = document.body.dataset.duoSpa;
    const link = event.target instanceof Element ? event.target.closest('a') : null;

    if (base === undefined || !link?.href || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if ((link.target && link.target !== '_self') || link.hasAttribute('download') || link.relList.contains('external') || link.closest('[data-duo-reload]')) return;

    const url = new URL(link.href);
    const inPanel = url.origin === location.origin && (url.pathname === base || url.pathname.startsWith(base.endsWith('/') ? base : `${base}/`));
    const onThisPage = url.hash !== '' && url.pathname === location.pathname && url.search === location.search;

    if (!inPanel || onThisPage || isException(url.pathname) || !window.Livewire) return;

    event.preventDefault();
    // Offline, the browser would replace the page by an error of its own, and what someone typed would be gone.
    void reachable().then((ok) => ok ? window.Livewire!.navigate(url.href) : document.dispatchEvent(new CustomEvent('duo:offline')));
});
