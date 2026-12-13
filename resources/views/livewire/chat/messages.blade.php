@php($latest = $messages->last())
<div class="messages" data-chat-scroll data-latest-message-id="{{ $latest?->id ?? 0 }}" data-latest-sender-id="{{ $latest?->sender_id ?? '' }}" data-current-user-id="{{ auth()->id() }}" wire:poll.1s.keep-alive="poll" aria-live="polite" aria-label="پیام‌ها">
    @include('livewire.chat.message-list', ['route' => 'media.direct', 'showSender' => false, 'canReply' => true])
</div>
