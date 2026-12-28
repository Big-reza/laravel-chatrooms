// Message list behaviour:
//  - auto-scroll while the reader is "pinned" to the bottom (+ "jump to latest" button)
//  - instant "pending" bubbles for messages that are still being sent
//  - reply / copy / jump-to-original buttons on bubbles
//
// Scroll rule: follow new messages only while the reader is pinned to the bottom.
// The pin is changed ONLY by the reader's own scrolling (never by polling/morphing),
// so scrolling up a little is respected and a new message never needs a manual nudge.
(() => {
    const ChatRoom = (window.ChatRoom = window.ChatRoom || {});

    const selector = '[data-chat-scroll]';
    const BOTTOM_GAP = 32;    // px from the bottom that still counts as "at the bottom"
    const JUMP_GAP = 160;     // px from the bottom before the "jump to latest" button shows
    const PENDING_TTL = 30000; // a pending bubble that never arrives is dropped after 30s
    const states = new WeakMap();

    const gapToBottom = (el) => el.scrollHeight - el.scrollTop - el.clientHeight;
    const toBottom = (el) => { el.scrollTop = el.scrollHeight; };

    // Jump now and once more after layout (images, fonts, emoji picker, etc.).
    const follow = (el) => {
        toBottom(el);
        requestAnimationFrame(() => {
            if (states.get(el)?.pinned) toBottom(el);
        });
    };

    const updateJump = (el) => {
        const button = document.querySelector('[data-jump-latest]');
        if (button) button.hidden = gapToBottom(el) < JUMP_GAP;
    };

    // ---------- long messages: "show more" ----------

    const MAX_BODY = 340;        // px of a bubble body shown before the button appears
    const expanded = new Set();   // message ids the reader opened on this page

    const applyMore = (el) => {
        el.querySelectorAll('.msg[data-msg-id] .msg-body').forEach((body) => {
            const bubble = body.closest('.msg');
            const id = bubble?.dataset.msgId ?? '';

            if (expanded.has(id)) {
                body.classList.remove('is-clipped');
                bubble?.querySelector('[data-more]')?.remove();
                return;
            }

            if (body.dataset.measured === '1') return;

            body.dataset.measured = '1';
            if (body.scrollHeight <= MAX_BODY + 40) return;

            body.classList.add('is-clipped');

            if (bubble && !bubble.querySelector('[data-more]')) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'msg-more';
                button.dataset.more = id;
                button.textContent = 'نمایش بیشتر';
                bubble.insertBefore(button, bubble.querySelector('.msg-foot'));
            }
        });
    };

    // ---------- pending (not yet confirmed) bubbles ----------

    // Ids of the viewer's own, confirmed messages currently in the list.
    const ownIds = (el) => [...el.querySelectorAll('.msg.out[data-msg-id]')].map((node) => Number(node.dataset.msgId));

    // Same fenced-code split as the server (app/Support/ChatMarkup.php), so a message that is
    // still sending already shows its code in a box instead of raw ``` text.
    const FENCE = '```';

    const makeCodeBox = (text) => {
        const box = document.createElement('div');
        box.className = 'msg-code';

        const head = document.createElement('div');
        head.className = 'msg-code-head';

        const tag = document.createElement('span');
        tag.textContent = 'کد';

        const copy = document.createElement('button');
        copy.type = 'button';
        copy.className = 'msg-code-copy';
        copy.dataset.copyCode = '1';
        copy.textContent = 'کپی';

        head.append(tag, copy);

        const pre = document.createElement('pre');
        const code = document.createElement('code');
        code.textContent = text;
        pre.append(code);

        box.append(head, pre);

        return box;
    };

    const buildBody = (text) => {
        const body = document.createElement('div');
        body.className = 'msg-body';

        const addText = (part) => {
            if (part.trim() === '') return;

            const paragraph = document.createElement('p');
            paragraph.className = 'msg-text';
            paragraph.textContent = part;
            body.append(paragraph);
        };

        if (!text.includes(FENCE)) {
            addText(text);
            return body;
        }

        let rest = text;

        while (rest.length) {
            const open = rest.indexOf(FENCE);
            if (open === -1) {
                addText(rest);
                break;
            }

            addText(rest.slice(0, open));

            const newline = rest.indexOf('\n', open + FENCE.length);
            const codeFrom = newline === -1 ? rest.length : newline + 1;
            const close = rest.indexOf(FENCE, codeFrom);
            const code = close === -1 ? rest.slice(codeFrom) : rest.slice(codeFrom, close);

            body.append(makeCodeBox(code.replace(/\n+$/, '')));
            rest = close === -1 ? '' : rest.slice(close + FENCE.length);
        }

        return body;
    };

    const buildPending = (item) => {
        const row = document.createElement('div');
        row.className = 'msg-row';
        row.dataset.pending = '1';

        const bubble = document.createElement('div');
        bubble.className = 'msg out is-pending';

        if (item.reply) {
            const quote = document.createElement('div');
            quote.className = 'msg-quote';
            const name = document.createElement('b');
            name.textContent = item.reply.name;
            const text = document.createElement('span');
            text.textContent = item.reply.text;
            quote.append(name, text);
            bubble.append(quote);
        }

        if (item.file) {
            const mime = item.file.type || '';

            if (mime.startsWith('image/')) {
                const image = document.createElement('img');
                image.className = 'msg-media';
                image.src = item.file.url;
                image.alt = item.file.name || '';
                bubble.append(image);
            } else if (mime.startsWith('video/')) {
                const video = document.createElement('video');
                video.className = 'msg-media';
                video.src = item.file.url;
                video.muted = true;
                video.playsInline = true;
                video.preload = 'metadata';
                bubble.append(video);
            } else {
                const file = document.createElement('span');
                file.className = 'msg-file';
                file.textContent = '📎 ' + (item.file.name || 'پیوست');
                bubble.append(file);
            }
        }

        const body = buildBody(item.text);

        const foot = document.createElement('div');
        foot.className = 'msg-foot';
        const time = document.createElement('time');
        time.className = 'msg-time';
        time.textContent = item.time;
        foot.append(time);

        bubble.append(body, foot);
        row.append(bubble);

        return row;
    };

    // Keeps exactly the still-unconfirmed bubbles at the end of the list.
    // Every newly arrived own message of the server confirms the oldest pending one.
    const syncPending = (el, state) => {
        const fresh = ownIds(el).filter((id) => id > state.ownBase);
        if (fresh.length) {
            state.queue.splice(0, fresh.length);
            state.ownBase = Math.max(...fresh);
        }

        const now = Date.now();
        state.queue = state.queue.filter((item) => now - item.at < PENDING_TTL);

        el.querySelectorAll('[data-pending]').forEach((node) => node.remove());
        state.queue.forEach((item) => el.appendChild(buildPending(item)));

        state.observer?.takeRecords(); // our own DOM changes must not re-trigger the observer
    };

    ChatRoom.addPending = (item) => {
        const el = document.querySelector(selector);
        if (!el) return false;

        init(el);
        const state = states.get(el);
        state.queue.push({ ...item, at: Date.now() });
        state.pinned = true;
        syncPending(el, state);
        follow(el);

        return true;
    };

    // The server refused the message: take the last pending bubble back.
    ChatRoom.dropPending = () => {
        const el = document.querySelector(selector);
        const state = el && states.get(el);
        if (!state) return;

        state.queue.pop();
        syncPending(el, state);
    };

    // ---------- list setup ----------

    function init(el) {
        if (states.has(el)) return;

        const state = {
            pinned: true,
            lastTop: 0,
            lastId: el.dataset.latestMessageId ?? '0',
            queue: [],
            ownBase: Math.max(0, ...ownIds(el)),
            observer: null,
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
            updateJump(el);
        }, { passive: true });

        // New or changed messages.
        state.observer = new MutationObserver(() => {
            if (!el.isConnected) return;

            const latestId = el.dataset.latestMessageId ?? '0';
            if (latestId !== state.lastId) {
                state.lastId = latestId;
                // Sending your own message always takes you to the bottom.
                if (el.dataset.latestSenderId === el.dataset.currentUserId) state.pinned = true;
            }

            syncPending(el, state);
            if (state.pinned) follow(el);
            updateJump(el);
            applyMore(el);
        });
        state.observer.observe(el, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['data-latest-message-id'] });

        // Images/videos finishing loading make the list taller.
        const onMediaLoad = () => { if (state.pinned) follow(el); updateJump(el); };
        el.addEventListener('load', onMediaLoad, true);
        el.addEventListener('loadedmetadata', onMediaLoad, true);

        // Container resized (composer grows, emoji picker opens, keyboard, rotation).
        if ('ResizeObserver' in window) {
            new ResizeObserver(() => { if (state.pinned) follow(el); updateJump(el); }).observe(el);
        }

        // First paint: start at the newest message, and again once fonts/images settle.
        follow(el);
        applyMore(el);
        document.fonts?.ready.then(() => { if (state.pinned) follow(el); });
        window.addEventListener('load', () => { if (state.pinned) follow(el); }, { once: true });
    }

    const scan = (root = document) => {
        if (root.matches?.(selector)) init(root);
        root.querySelectorAll?.(selector).forEach(init);
    };

    // Pick up chat lists whenever Livewire (re)creates them.
    new MutationObserver((records) => {
        for (const record of records) record.addedNodes.forEach((node) => node.nodeType === 1 && scan(node));
    }).observe(document.documentElement, { childList: true, subtree: true });

    document.addEventListener('DOMContentLoaded', () => scan());
    document.addEventListener('livewire:navigated', () => {
        expanded.clear(); // message ids are per conversation, so a page swap starts fresh
        scan();
    });
    scan();

    // ---------- bubble buttons (delegated, so they survive every re-render) ----------

    const copyText = async (text) => {
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const box = document.createElement('textarea');
            box.value = text;
            box.style.cssText = 'position:fixed;opacity:0';
            document.body.append(box);
            box.select();
            try { document.execCommand('copy'); } catch { /* nothing else to try */ }
            box.remove();
        }
    };

    document.addEventListener('click', (event) => {
        const more = event.target.closest('[data-more]');
        if (more) {
            const scroller = document.querySelector(selector);
            const before = scroller?.scrollHeight ?? 0;

            expanded.add(more.dataset.more);
            if (scroller) {
                applyMore(scroller);
                // Keep the reader in place: only the opened bubble gets taller.
                scroller.scrollTop += scroller.scrollHeight - before;
            }
            return;
        }

        const code = event.target.closest('[data-copy-code]');
        if (code) {
            const text = code.closest('.msg-code')?.querySelector('pre')?.textContent ?? '';
            if (text) copyText(text).then(() => window.toast?.('کد کپی شد.'));
            return;
        }

        const reply = event.target.closest('[data-reply]');
        if (reply) {
            window.dispatchEvent(new CustomEvent('chat-reply', {
                detail: { id: Number(reply.dataset.reply), name: reply.dataset.replyName, text: reply.dataset.replyText },
            }));
            return;
        }

        const copy = event.target.closest('[data-copy]');
        if (copy) {
            const text = copy.closest('.msg')?.querySelector('.msg-body')?.textContent ?? '';
            if (text) copyText(text).then(() => window.toast?.('متن کپی شد.'));
            return;
        }

        const jump = event.target.closest('[data-jump]');
        if (jump) {
            const target = document.getElementById(`msg-${jump.dataset.jump}`);
            if (!target) {
                window.toast?.('پیام اصلی بین ۱۰۰ پیام آخر نیست.');
                return;
            }
            target.scrollIntoView({ block: 'center', behavior: 'smooth' });
            target.classList.add('is-flash');
            setTimeout(() => target.classList.remove('is-flash'), 1600);
            return;
        }

        if (event.target.closest('[data-jump-latest]')) {
            const el = document.querySelector(selector);
            if (!el) return;
            const state = states.get(el);
            if (state) state.pinned = true;
            el.scrollTo({ top: el.scrollHeight, behavior: 'smooth' });
        }
    });
})();
