@php($latest = $messages->last())
<div class="messages" data-chat-scroll data-latest-message-id="{{ $latest?->id ?? 0 }}" data-latest-sender-id="{{ $latest?->sender_id ?? '' }}" data-current-user-id="{{ auth()->id() }}" wire:poll.1s="poll" aria-live="polite" aria-label="پیام‌های گروه">
    @include('livewire.chat._list', ['route' => 'media.group', 'showSender' => true, 'canReply' => true])
</div>
