// Chat auto-scroll.
// Rule: follow new messages only while the reader is "pinned" to the bottom.
// The pin is changed ONLY by the reader's own scrolling (never by polling/morphing),
// so scrolling up a little is respected and a new message never needs a manual nudge.
(() => {
    const selector = '[data-chat-scroll]';
    const BOTTOM_GAP = 32; // px from the bottom that still counts as "at the bottom"
    const states = new WeakMap();

    const gapToBottom = (el) => el.scrollHeight - el.scrollTop - el.clientHeight;

    const toBottom = (el) => {
        el.scrollTop = el.scrollHeight;
    };

    // Jump now and once more after layout (images, fonts, emoji picker, etc.).
    const follow = (el) => {
        toBottom(el);
        requestAnimationFrame(() => {
            if (states.get(el)?.pinned) toBottom(el);
        });
    };

    const init = (el) => {
        if (states.has(el)) return;

        const state = {
            pinned: true,
            lastTop: 0,
            lastId: el.dataset.latestMessageId ?? '0',
        };
        states.set(el, state);

        // The reader decides whether we are pinned.
        el.addEventListener('scroll', () => {
            const gap = gapToBottom(el);
            const scrolledUp = el.scrollTop < state.lastTop - 1;

            if (gap <= 2) state.pinned = true;
            else if (scrolledUp) state.pinned = false;
            else if (gap <= BOTTOM_GAP) state.pinned = true;

            state.lastTop = el.scrollTop;
        }, { passive: true });

        // New or changed messages.
        new MutationObserver(() => {
            if (!el.isConnected) return;

            const latestId = el.dataset.latestMessageId ?? '0';
            if (latestId !== state.lastId) {
                state.lastId = latestId;
                // Sending your own message always takes you to the bottom.
                if (el.dataset.latestSenderId === el.dataset.currentUserId) state.pinned = true;
            }

            if (state.pinned) follow(el);
        }).observe(el, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['data-latest-message-id'] });

        // Images/videos finishing loading make the list taller.
        const onMediaLoad = () => { if (state.pinned) follow(el); };
        el.addEventListener('load', onMediaLoad, true);
        el.addEventListener('loadedmetadata', onMediaLoad, true);

        // Container resized (composer grows, emoji picker opens, keyboard, rotation).
        if ('ResizeObserver' in window) {
            new ResizeObserver(() => { if (state.pinned) follow(el); }).observe(el);
        }

        // First paint: start at the newest message, and again once fonts/images settle.
        follow(el);
        document.fonts?.ready.then(() => { if (state.pinned) follow(el); });
        window.addEventListener('load', () => { if (state.pinned) follow(el); }, { once: true });
    };

    const scan = (root = document) => {
        if (root.matches?.(selector)) init(root);
        root.querySelectorAll?.(selector).forEach(init);
    };

    // Pick up chat lists whenever Livewire (re)creates them.
    new MutationObserver((records) => {
        for (const record of records) record.addedNodes.forEach((node) => node.nodeType === 1 && scan(node));
    }).observe(document.documentElement, { childList: true, subtree: true });

    document.addEventListener('DOMContentLoaded', () => scan());
    scan();
})();
