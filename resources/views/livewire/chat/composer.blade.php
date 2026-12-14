{{-- Shared composer. Needs the ComposesMessages state + $emojiCategories --}}
<div class="composer" x-data="{ reply: null, attachOpen: false }" x-init="ChatRoom.initComposer($refs.box)"
    x-on:chat-reply.window="reply = $event.detail; $wire.replyingToId = $event.detail.id; $nextTick(() => $refs.box.focus())"
    x-on:keydown.escape="if (reply) { reply = null; $wire.replyingToId = null }">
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
            <button type="button" class="icon-btn icon-btn-sm" wire:click="removeAttachment" aria-label="حذف پیوست">×</button>
        </div>
    @endif
    <small class="hint" wire:loading wire:target="attachment">در حال بارگذاری پیوست…</small>

    @if ($emojiPickerOpen && $emojiCategories)
        @php($activeCategory = $emojiCategories[$emojiCategory] ?? $emojiCategories[0])
        <div class="emoji-picker" role="dialog" aria-label="انتخاب ایموجی">
            <div class="emoji-tabs" role="tablist">
                @foreach ($emojiCategories as $index => $category)
                    <button type="button" class="emoji-tab {{ $emojiCategory === $index ? 'is-active' : '' }}" wire:click="selectEmojiCategory({{ $index }})" title="{{ $category['name'] }}" aria-label="{{ $category['name'] }}">{{ $category['icon'] }}</button>
                @endforeach
                <button type="button" class="emoji-tab emoji-close" wire:click="toggleEmojiPicker" aria-label="بستن">×</button>
            </div>
            <div class="emoji-grid">
                @foreach ($activeCategory['items'] as $emoji)
                    @php($flag = \App\Support\ChatEmojiCatalog::flagImage($emoji))
                    <button type="button" class="emoji-option" wire:click="addEmoji('{{ $emoji }}')" x-on:click="$nextTick(() => document.getElementById('text-box')?.focus())" aria-label="{{ $emoji }}">
                        @if ($flag)<img src="{{ $flag }}" alt="{{ $emoji }}" loading="lazy" decoding="async">@else{{ $emoji }}@endif
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <form class="composer-row" x-on:submit.prevent="ChatRoom.send($refs.box, $wire, reply); reply = null">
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
                        <input class="visually-hidden" type="file" id="chat-attachment" data-chat-attachment wire:model="attachment" accept="image/*,video/mp4,video/webm,video/quicktime" x-on:change="attachOpen = false">
                    @endif
                    <button class="composer-menu-item" type="button" x-on:click="attachOpen = false; ChatRoom.toggleCode($refs.box)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m9 8-4 4 4 4M15 8l4 4-4 4"/></svg>
                        <span>حالت کد</span>
                    </button>
                </div>
            </div>
            <button class="icon-btn" type="button" wire:click="toggleEmojiPicker" aria-expanded="{{ $emojiPickerOpen ? 'true' : 'false' }}" aria-label="ایموجی" title="ایموجی">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/></svg>
            </button>
        </div>
        <textarea id="text-box" x-ref="box" wire:model="message" dir="rtl" rows="1" maxlength="10000" placeholder="پیام بنویس…" aria-label="متن پیام"
            x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); ChatRoom.send($refs.box, $wire, reply); reply = null }"
            x-on:input="ChatRoom.saveDraft($refs.box)"
            x-on:paste="const image = [...($event.clipboardData?.items ?? [])].find(item => item.type.startsWith('image/')); if (image) { const file = image.getAsFile(); const transfer = new DataTransfer(); transfer.items.add(new File([file], 'clipboard-image.png', { type: file.type })); const input = document.getElementById('chat-attachment'); if (input) { input.files = transfer.files; input.dispatchEvent(new Event('change', { bubbles: true })); } }"></textarea>
        <button class="send-btn" type="submit" aria-label="ارسال">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21 23 12 2.01 3 2 10l15 2-15 2z"/></svg>
        </button>
    </form>
</div>
