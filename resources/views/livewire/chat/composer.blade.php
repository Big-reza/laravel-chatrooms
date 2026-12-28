{{-- Shared composer. Needs the ComposesMessages state + $emojiCategories --}}
@php($emojiCategories = $emojiCategories ?? [])
<div class="composer"
    x-data="{
        reply: null,
        attachOpen: false,
        emojiOpen: false,
        emojiTab: 0,
        emojis: @js($emojiCategories),
        pendingFile: null,
        pickFile(event) {
            const file = event.target.files?.[0] ?? null;
            this.pendingFile = file ? { name: file.name, type: file.type, url: URL.createObjectURL(file) } : null;
        },
        submit() {
            const file = this.pendingFile;
            const currentReply = this.reply;
            this.pendingFile = null;
            this.reply = null;
            ChatRoom.send(this.$refs.box, this.$wire, currentReply, file);
        },
    }"
    x-init="ChatRoom.initComposer($refs.box)"
    x-on:chat-reply.window="reply = $event.detail; $wire.replyingToId = $event.detail.id; $nextTick(() => $refs.box.focus())"
    x-on:keydown.escape="emojiOpen = false; if (reply) { reply = null; $wire.replyingToId = null }">
    <button type="button" class="jump-latest" data-jump-latest wire:ignore hidden aria-label="رفتن به آخرین پیام" title="رفتن به آخرین پیام">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
    </button>

    {{-- Reply bar: filled by the "reply" button of a bubble (see chat-list.js) --}}
    <div class="reply-bar" x-show="reply" x-cloak>
        <div class="reply-bar-body">
            <b x-text="reply?.name"></b>
            <span x-text="reply?.text"></span>
        </div>
        <button type="button" class="icon-btn icon-btn-sm" x-on:click="reply = null; $wire.replyingToId = null" aria-label="لغو پاسخ" title="لغو پاسخ">×</button>
    </div>

    @error('message')<p class="error">{{ $message }}</p>@enderror
    @error('attachment')<p class="error">{{ $message }}</p>@enderror
    @if ($attachment)
        <div class="attach-chip">
            <span>📎 {{ $attachment->getClientOriginalName() }}</span>
            <button type="button" class="icon-btn icon-btn-sm" wire:click="removeAttachment" x-on:click="pendingFile = null" aria-label="حذف پیوست">×</button>
        </div>
    @endif
    <small class="hint" wire:loading wire:target="attachment">در حال بارگذاری پیوست…</small>

    <div class="emoji-picker" x-show="emojiOpen" x-cloak role="dialog" aria-label="انتخاب ایموجی">
        <div class="emoji-tabs" role="tablist">
            <template x-for="(category, index) in emojis" :key="'cat-' + index">
                <button type="button" class="emoji-tab" x-bind:class="{ 'is-active': emojiTab === index }" x-on:click="emojiTab = index" x-bind:title="category.name" x-bind:aria-label="category.name">
                    <img x-bind:src="ChatRoom.emojiUrl(category.icon)" alt="" width="20" height="20" loading="lazy" decoding="async">
                </button>
            </template>
            <button type="button" class="emoji-tab emoji-close" x-on:click="emojiOpen = false" aria-label="بستن">×</button>
        </div>
        <div class="emoji-grid">
            <template x-for="(emoji, index) in (emojis[emojiTab]?.items ?? [])" :key="emojiTab + '-' + index">
                <button type="button" class="emoji-option" x-on:click="ChatRoom.addEmoji($refs.box, emoji)" x-bind:aria-label="emoji">
                    <img x-bind:src="ChatRoom.emojiUrl(emoji)" x-bind:alt="emoji" loading="lazy" decoding="async">
                </button>
            </template>
        </div>
    </div>

    <form class="composer-row" x-on:submit.prevent="submit">
        <div class="composer-tools">
            <div class="composer-attach" x-on:click.outside="attachOpen = false">
                <button class="icon-btn" type="button" x-on:click="attachOpen = ! attachOpen" x-bind:aria-expanded="attachOpen ? 'true' : 'false'" aria-label="افزودن" title="افزودن">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                </button>
                <div class="composer-menu" x-show="attachOpen" x-cloak>
                    @if (auth()->user()->canSendMedia())
                        <label class="composer-menu-item" for="chat-attachment">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="1.6"/><path d="m4 18 5-5 4 4 3-3 4 4"/></svg>
                            <span>عکس یا ویدیو</span>
                        </label>
                        <input class="visually-hidden" type="file" id="chat-attachment" data-chat-attachment wire:model="attachment" accept="image/*,video/mp4,video/webm,video/quicktime" x-on:change="attachOpen = false; pickFile($event)">
                    @endif
                    <button class="composer-menu-item" type="button" x-on:click="attachOpen = false; ChatRoom.toggleCode($refs.box)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m9 8-4 4 4 4M15 8l4 4-4 4"/></svg>
                        <span>حالت کد</span>
                    </button>
                </div>
            </div>
            <button class="icon-btn" type="button" x-on:click="emojiOpen = ! emojiOpen" x-bind:aria-expanded="emojiOpen ? 'true' : 'false'" aria-label="ایموجی" title="ایموجی">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/></svg>
            </button>
        </div>
        <textarea id="text-box" x-ref="box" wire:model="message" dir="rtl" rows="1" maxlength="10000" placeholder="پیام بنویس…" aria-label="متن پیام"
            x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); submit() }"
            x-on:input="ChatRoom.saveDraft($refs.box)"
            x-on:paste="const image = [...($event.clipboardData?.items ?? [])].find(item => item.type.startsWith('image/')); if (image) { const file = image.getAsFile(); const transfer = new DataTransfer(); transfer.items.add(new File([file], 'clipboard-image.png', { type: file.type })); const input = document.getElementById('chat-attachment'); if (input) { input.files = transfer.files; input.dispatchEvent(new Event('change', { bubbles: true })); } }"></textarea>
        <button class="send-btn" type="submit" aria-label="ارسال">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21 23 12 2.01 3 2 10l15 2-15 2z"/></svg>
        </button>
    </form>
</div>
