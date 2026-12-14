@php($latest = $messages->last())
<div class="messages" data-chat-scroll data-latest-message-id="{{ $latest?->id ?? 0 }}" data-latest-sender-id="{{ $latest?->sender_id ?? '' }}" data-current-user-id="{{ auth()->id() }}" @if ($pollSeconds > 0) wire:poll.{{ $pollSeconds }}s.keep-alive="poll" @endif aria-live="polite" aria-label="پیام‌های کانال">
    @include('livewire.chat.message-list', ['route' => 'media.channel', 'showSender' => true, 'canReply' => true])
</div>
