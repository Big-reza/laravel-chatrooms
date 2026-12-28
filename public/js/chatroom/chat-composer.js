// Composer helpers used by the Alpine attributes in livewire/chat/composer.blade.php:
//  - ChatRoom.send(): shows the message instantly, then sends it to the server
//  - ChatRoom.addEmoji() / emojiUrl(): local emoji picker, no server round trip
//  - drafts: unsent text survives a reload / navigation
(() => {
    const ChatRoom = (window.ChatRoom = window.ChatRoom || {});

    const draftKey = () => `chatroom:draft:${location.pathname}`;

    const storage = {
        get: () => { try { return localStorage.getItem(draftKey()); } catch { return null; } },
        set: (value) => { try { localStorage.setItem(draftKey(), value); } catch { /* private mode */ } },
        clear: () => { try { localStorage.removeItem(draftKey()); } catch { /* private mode */ } },
    };

    const clock = () => new Date().toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });

    ChatRoom.saveDraft = (box) => {
        if (box.value.trim()) storage.set(box.value);
        else storage.clear();
    };

    // Restore an unsent draft (after Alpine has wired up wire:model on the textarea).
    ChatRoom.initComposer = (box) => {
        const draft = storage.get();
        if (!draft || box.value) return;

        setTimeout(() => {
            box.value = draft;
            box.dispatchEvent(new Event('input', { bubbles: true }));
        }, 0);
    };

    // Wrap the selected text (or an empty block) in a code fence, so the bubble shows
    // it in a monospace box. The textarea itself keeps its normal look.
    ChatRoom.toggleCode = (box) => {
        if (!box) return;

        const start = box.selectionStart;
        const end = box.selectionEnd;
        const selected = box.value.slice(start, end);
        const fence = '```';

        box.setRangeText(`${fence}\n${selected}\n${fence}`, start, end, 'preserve');

        if (selected.trim() === '') {
            const caret = start + fence.length + 1;
            box.setSelectionRange(caret, caret);
        }

        box.dispatchEvent(new Event('input', { bubbles: true }));
        ChatRoom.saveDraft(box);
        box.focus();
    };

    // Local SVG path of one emoji: public/emojis/twemoji/<codepoints>.svg (variation selectors dropped).
    const emojiCache = new Map();

    ChatRoom.emojiUrl = (emoji) => {
        if (!emoji) return '';
        if (emojiCache.has(emoji)) return emojiCache.get(emoji);

        const parts = [];

        for (const char of emoji) {
            const codepoint = char.codePointAt(0);
            if (codepoint !== 0xfe0f) parts.push(codepoint.toString(16));
        }

        const base = document.documentElement.dataset.emojiBase || '/emojis/twemoji';
        const url = `${base}/${parts.join('-')}.svg`;
        emojiCache.set(emoji, url);

        return url;
    };

    // Insert an emoji at the caret and let wire:model pick it up (no request needed).
    ChatRoom.addEmoji = (box, emoji) => {
        if (!box || !emoji) return;

        const start = box.selectionStart ?? box.value.length;
        const end = box.selectionEnd ?? box.value.length;

        box.setRangeText(emoji, start, end, 'end');
        box.dispatchEvent(new Event('input', { bubbles: true }));
        ChatRoom.saveDraft(box);
        box.focus();
    };

    // Every message goes out "optimistically": the bubble appears at once (with a file preview
    // for attachments) and the composer is free again while the request is still travelling.
    ChatRoom.send = (box, wire, reply, file = null) => {
        const text = box.value.trim();
        const hasFile = Boolean(wire.attachment || file);

        if (text === '' && !hasFile) return;

        if (text.length > 10000) {
            wire.sendMessage();
            return;
        }

        if (wire.message !== box.value) wire.message = box.value;

        const shown = ChatRoom.addPending({
            text,
            time: clock(),
            reply: reply ? { name: reply.name, text: reply.text } : null,
            file: file ? { name: file.name, type: file.type, url: file.url } : null,
        });

        const request = wire.sendMessage();
        box.value = '';
        storage.clear();

        // The server kept the text or the file (validation / permission error): undo and give the text back.
        const failed = () => (text === '' ? Boolean(wire.attachment) : wire.message === text);

        const restore = () => {
            if (shown) ChatRoom.dropPending();
            if (text !== '' && !box.value) {
                box.value = text;
                ChatRoom.saveDraft(box);
            }
        };

        Promise.resolve(request)
            .then(() => { if (failed()) restore(); })
            .catch(restore);
    };
})();
