// Composer helpers used by the Alpine attributes in livewire/chat/_composer.blade.php:
//  - ChatRoom.send(): shows the message instantly, then sends it to the server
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

    // Plain text goes out "optimistically": the bubble appears at once and the textarea is free
    // again while the request is still travelling. Files / errors fall back to the normal path.
    ChatRoom.send = (box, wire, reply) => {
        const text = box.value.trim();
        const hasFile = Boolean(wire.attachment);

        if (text === '' && !hasFile) return;

        if (hasFile || text.length > 10000) {
            wire.sendMessage();
            return;
        }

        if (wire.message !== box.value) wire.message = box.value;

        const shown = ChatRoom.addPending({
            text,
            time: clock(),
            reply: reply ? { name: reply.name, text: reply.text } : null,
        });

        const request = wire.sendMessage();
        box.value = '';
        storage.clear();

        // The server kept the text (validation / permission error): undo and give the text back.
        const restore = () => {
            if (shown) ChatRoom.dropPending();
            if (!box.value) {
                box.value = text;
                ChatRoom.saveDraft(box);
            }
        };

        Promise.resolve(request)
            .then(() => { if (wire.message === text) restore(); })
            .catch(restore);
    };
})();
