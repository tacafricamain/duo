// Prototype 0.11: native <dialog> elements, stacked. The server owns the stack; the browser
// owns whether each one is open and where the focus goes.

(() => {
    // Remember the button that asked for a dialog. By the time the dialog arrives, focus may have
    // moved, and Safari never focuses a clicked button in the first place.
    let opener = null;
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-duo-opens]');
        if (button) opener = button;
    }, true);

    // The button may be gone: its row was deleted, or moved to another page.
    const giveFocusBack = (button) => {
        const below = [...document.querySelectorAll('dialog[open]')].pop();
        const target = button?.isConnected ? button : (below?.querySelector('.duo-input') ?? document.querySelector('[data-duo-heading]'));
        target?.focus({ preventScroll: true });
    };

    document.addEventListener('alpine:init', () => {
        Alpine.data('duoDialog', (depth) => ({
            opener: null,

            init() {
                this.opener = opener;
                this.$root.showModal();
            },

            // Close at once, then tell the server. Waiting for the reply would feel slow.
            // $root, not $el: called from a button, $el is that button.
            dismiss() {
                this.$root.close();
                giveFocusBack(this.opener);
                this.$wire.$island('dialogs').closeDialog(depth);
            },

            focusError() {
                this.$nextTick(() => this.$root.querySelector('[aria-invalid="true"]')?.focus());
            },

            // The server has removed the dialog: after a submit, or after dismiss().
            // A timer, not an animation frame: frames can be a quarter of a second away, and
            // whatever is typed in between is lost.
            destroy() {
                const button = this.opener;
                setTimeout(() => {
                    if (! document.activeElement || document.activeElement === document.body) giveFocusBack(button);
                });
            },
        }));
    });
})();
