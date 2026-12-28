<div class="workspace has-conversation">
    <livewire:chat.sidebar active-type="user" :active-id="$recipientId" :key="'side-user-'.$recipientId" />
    <section class="panel">
        <header class="panel-head">
            <x-avatar :user="$recipient" size="lg" />
            <div class="panel-title">
                <strong>{{ $recipient->name }}@if ($blockedByMe)<span class="badge badge-muted">بلاک شده</span>@endif</strong>
                <span>گفتگوی خصوصی</span>
            </div>
            @if ($blockFeatureEnabled && $blockedByMe)
                <button type="button" class="btn btn-ghost btn-sm" wire:click="unblockUser">رفع بلاک</button>
            @elseif ($blockFeatureEnabled && ! $blockedBetween)
                <button type="button" class="btn btn-ghost btn-sm" wire:click="blockUser" wire:confirm="«{{ $recipient->name }}» بلاک شود؟ تا وقتی بلاک است هیچ‌کدام نمی‌توانید پیام بفرستید.">بلاک کردن</button>
            @endif
        </header>
        <livewire:chat.messages :conversation-id="$conversationId" :key="'conversation-'.$conversationId" />
        @if ($canSend)
            @include('livewire.chat.composer')
        @elseif ($blockedByMe)
            <div class="readonly"><span>این کاربر را بلاک کرده‌ای. برای ارسال پیام، بلاک را بردار.</span></div>
        @elseif ($blockedBetween)
            <div class="readonly"><span>امکان ارسال پیام در این گفتگو نیست.</span></div>
        @else
            <div class="readonly"><span>ارسال پیام در این بخش توسط مدیر بسته شده است.</span></div>
        @endif
    </section>
</div>
