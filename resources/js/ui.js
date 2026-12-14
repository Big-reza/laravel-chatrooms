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

        // A user who closed the banner keeps it closed for this deadline and this session.
        const hiddenKey = `purge-hidden-${banner.dataset.purgeAt}`;
        if (sessionStorage.getItem(hiddenKey)) {
            banner.remove();
            return;
        }

        banner.querySelector('[data-purge-close]')?.addEventListener('click', () => {
            sessionStorage.setItem(hiddenKey, '1');
            clearInterval(timer);
            banner.remove();
        });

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

// Mobile: keep the app exactly as tall as the visible area. The keyboard and the browser
// toolbars change that height; without this the composer slides under the keyboard and the
// page jumps when a toolbar hides while a message arrives.
(() => {
    const viewport = window.visualViewport;
    if (!viewport) return;

    const sync = () => {
        const root = document.documentElement;
        const chatPage = document.querySelector('.shell') && window.matchMedia('(max-width: 860px)').matches;

        if (!chatPage) {
            root.style.removeProperty('--app-height');
            return;
        }

        root.style.setProperty('--app-height', `${Math.round(viewport.height)}px`);
    };

    viewport.addEventListener('resize', sync);
    window.addEventListener('resize', sync);
    window.addEventListener('orientationchange', sync);
    document.addEventListener('livewire:navigated', sync);
    sync();
})();
