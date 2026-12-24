/**
 * Menus, option lists and the calendar: a box next to a button, above everything else.
 * One can be open at a time. It closes on Escape, a click elsewhere, or when focus leaves it.
 */

let panel: HTMLElement | null = null;
let anchor: HTMLElement | null = null;

export const openPanel = (): HTMLElement | null => panel;
export const isOpenFor = (button: HTMLElement): boolean => panel !== null && anchor === button;

export function open(box: HTMLElement, button: HTMLElement, matchWidth = false): void {
    close();
    [panel, anchor] = [box, button];
    button.setAttribute('aria-expanded', 'true');
    box.showPopover();
    box.style.minWidth = matchWidth ? `${button.closest('.duo-control')!.clientWidth}px` : '';
    place();
}

export function close(returnFocus = false): void {
    if (!panel || !anchor) return;

    const [box, button] = [panel, anchor];
    const hadFocus = box.contains(document.activeElement);
    [panel, anchor] = [null, null];
    button.setAttribute('aria-expanded', 'false');
    if (box.isConnected) box.hidePopover();
    if (returnFocus || hadFocus) button.focus();
}

/** Below the button and lined up with its start. Moves above or sideways where there is no room. */
function place(): void {
    if (!panel || !anchor) return;
    if (!anchor.isConnected || !panel.isConnected) return close();

    const gap = 4;
    const edge = 8;
    const from = (anchor.closest('.duo-control') ?? anchor).getBoundingClientRect();
    const { offsetWidth: width, offsetHeight: height } = panel;
    const atEnd = !anchor.closest('.duo-control') && (getComputedStyle(anchor).direction === 'rtl' ? from.left < innerWidth / 2 : from.left > innerWidth / 2);
    const startsLeft = (getComputedStyle(anchor).direction === 'ltr') !== atEnd;
    const left = startsLeft ? from.left : from.right - width;
    const below = from.bottom + gap;
    const above = from.top - gap - height;
    const top = below + height > innerHeight - edge && above >= edge ? above : below;

    panel.style.left = `${Math.max(edge, Math.min(left, innerWidth - width - edge))}px`;
    panel.style.top = `${Math.max(edge, Math.min(top, innerHeight - height - edge))}px`;
}

addEventListener('resize', place);
addEventListener('scroll', (event) => { if (!(event.target instanceof Node && panel?.contains(event.target))) place(); }, { capture: true, passive: true });

document.addEventListener('pointerdown', (event) => {
    if (panel && event.target instanceof Node && !panel.contains(event.target) && !anchor?.contains(event.target)) close();
}, true);

document.addEventListener('keydown', (event) => {
    if (panel && event.key === 'Escape') {
        // Otherwise the dialog behind it would close as well.
        event.preventDefault();
        event.stopPropagation();
        close(true);
    }
}, true);

document.addEventListener('focusin', (event) => {
    if (panel && event.target instanceof Node && !panel.contains(event.target) && !anchor?.contains(event.target)) close();
});
