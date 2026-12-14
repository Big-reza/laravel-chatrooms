{{-- Shared composer. Needs the ComposesMessages state + $emojiCategories --}}
<div class="composer" x-data="{ reply: null }" x-init="ChatRoom.initComposer($refs.box)"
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
            <button class="icon-btn" type="button" x-on:click="ChatRoom.toggleCode($refs.box)" aria-label="بلوک کد" title="بلوک کد">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m9 8-4 4 4 4M15 8l4 4-4 4"/></svg>
            </button>
            <button class="icon-btn" type="button" wire:click="toggleEmojiPicker" aria-expanded="{{ $emojiPickerOpen ? 'true' : 'false' }}" aria-label="ایموجی" title="ایموجی">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01"/></svg>
            </button>
            @if (auth()->user()->canSendMedia())
                <label class="icon-btn" for="chat-attachment" title="ارسال عکس یا ویدیو" aria-label="مدیا">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m21.4 11.1-8.5 8.5a6 6 0 0 1-8.5-8.5l9.2-9.2a4 4 0 0 1 5.7 5.7L10 16.9a2 2 0 0 1-2.8-2.8l8.5-8.5"/></svg>
                </label>
                <input class="visually-hidden" type="file" id="chat-attachment" data-chat-attachment wire:model="attachment" accept="image/*,video/mp4,video/webm,video/quicktime">
            @endif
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
