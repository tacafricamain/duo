// Duo's script. Components register themselves here from Phase 1 on.

declare global {
    interface Window {
        Duo: { version: string };
    }
}

/** Filled in by build.mjs. */
declare const DUO_VERSION: string;

// Published assets can be older than the installed package. This is how to tell.
window.Duo = { version: DUO_VERSION };

export {};
