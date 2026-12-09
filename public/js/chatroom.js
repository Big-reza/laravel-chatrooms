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
// Small UI helpers: back button, theme switch and toasts.

const sameOriginReferrer = () => {
    try {
        return document.referrer !== '' && new URL(document.referrer).origin === location.origin;
    } catch {
        return false;
    }
};

// Back button: go to the previous page; otherwise follow its fallback link.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-back]');
    if (!button || !sameOriginReferrer() || history.length < 2) return;

    event.preventDefault();
    history.back();
});

// Hide the back button when there is nowhere to go (it would only point at the same page).
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-back]').forEach((button) => {
        const samePage = new URL(button.href, location.href).pathname === location.pathname;
        if (samePage && !sameOriginReferrer()) button.hidden = true;
    });
});

// Light/dark theme toggle (light is the default, see layouts/_head).
document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-theme-toggle]')) return;

    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    localStorage.setItem('theme', next);
});

// Toasts: window.toast('text') or a Livewire `toast` event with a `message` param.
const showToast = (message) => {
    const host = document.querySelector('[data-toast-host]');
    if (!host || !message) return;

    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    host.appendChild(toast);
    setTimeout(() => toast.remove(), 3200);
};

window.toast = showToast;
window.addEventListener('toast', (event) => {
    const detail = event.detail;
    showToast(detail?.message ?? detail?.[0]?.message ?? (typeof detail === 'string' ? detail : ''));
});
document.addEventListener('DOMContentLoaded', () => showToast(window.__flash));

// Countdown banner for the timed message purge.
(() => {
    const faNum = (n) => n.toLocaleString('fa-IR');
    const format = (ms) => {
        let s = Math.max(0, Math.floor(ms / 1000));
        const d = Math.floor(s / 86400); s %= 86400;
        const h = Math.floor(s / 3600); s %= 3600;
        const m = Math.floor(s / 60); s %= 60;
        const parts = [];
        if (d) parts.push(`${faNum(d)} روز`);
        if (d || h) parts.push(`${faNum(h)} ساعت`);
        parts.push(`${faNum(m)} دقیقه`);
        if (!d) parts.push(`${faNum(s)} ثانیه`);
        return parts.join(' و ');
    };

    const start = () => {
        const banner = document.querySelector('[data-purge-at]');
        if (!banner) return;

        const target = new Date(banner.dataset.purgeAt).getTime();
        const label = banner.querySelector('[data-purge-left]');
        let reloadScheduled = false;

        const tick = () => {
            const left = target - Date.now();
            if (left > 0) {
                label.textContent = format(left);
                return;
            }

            label.textContent = 'کمتر از یک ثانیه';
            clearInterval(timer);
            // Reload once so the page shows the cleaned chats / next deadline.
            const key = `purge-reload-${target}`;
            if (!reloadScheduled && !sessionStorage.getItem(key)) {
                reloadScheduled = true;
                sessionStorage.setItem(key, '1');
                setTimeout(() => location.reload(), 4000);
            }
        };

        const timer = setInterval(tick, 1000);
        tick();
    };

    document.addEventListener('DOMContentLoaded', start);
})();
