import { near } from './dom';

/** Names an icon button when it is hovered or focused. On a collapsed navigation it names the pages. */

const TARGETS = '[data-duo-tip], [data-duo-nav="rail"] .duo-nav-item';
let tip: HTMLElement | null = null;
let target: HTMLElement | null = null;
let timer = 0;

function show(element: HTMLElement, described: Element): void {
    hide();

    const text = element.dataset.duoTip ?? (matchMedia('(min-width: 64rem)').matches ? element.textContent!.trim() : '');
    if (!text) return;

    if (!tip?.isConnected) {
        tip = document.createElement('div');
        tip.id = 'duo-tooltip';
        tip.className = 'duo-tooltip';
        tip.popover = 'manual';
        tip.setAttribute('role', 'tooltip');
        document.body.append(tip);
    }

    target = element;
    tip.textContent = text;
    tip.showPopover();

    // Its name is already the same text. Repeating it would only be noise.
    if (described.getAttribute('aria-label') !== text) described.setAttribute('aria-describedby', tip.id);

    const from = element.getBoundingClientRect();
    const { offsetWidth: width, offsetHeight: height } = tip;
    const top = from.bottom + 6 + height > innerHeight ? from.top - 6 - height : from.bottom + 6;
    tip.style.left = `${Math.max(4, Math.min(from.left + from.width / 2 - width / 2, innerWidth - width - 4))}px`;
    tip.style.top = `${top}px`;
}

function hide(): void {
    clearTimeout(timer);

    if (target) {
        for (const element of [target, ...target.querySelectorAll('[aria-describedby="duo-tooltip"]')]) {
            if (element.getAttribute('aria-describedby') === 'duo-tooltip') element.removeAttribute('aria-describedby');
        }
        if (tip?.isConnected) tip.hidePopover();
    }

    target = null;
}

document.addEventListener('pointerover', (event) => {
    const element = near(event, TARGETS);

    if (element === target) return;
    hide();
    if (element && event.pointerType === 'mouse') timer = window.setTimeout(() => element.isConnected && show(element, element), 400);
});

document.addEventListener('focusin', (event) => {
    const element = near(event, TARGETS);
    if (element && event.target instanceof Element && event.target.matches(':focus-visible')) show(element, event.target);
});

document.addEventListener('focusout', hide);
document.addEventListener('pointerdown', hide, true);
document.addEventListener('scroll', hide, { capture: true, passive: true });
document.addEventListener('keydown', (event) => { if (event.key === 'Escape') hide(); });
