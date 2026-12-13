<div class="workspace has-conversation">
    <livewire:chat.sidebar active-type="user" :active-id="$recipientId" :key="'side-user-'.$recipientId" />
    <section class="panel">
        <header class="panel-head">
            <x-avatar :user="$recipient" size="lg" />
            <div class="panel-title">
                <strong>{{ $recipient->name }}</strong>
                <span>گفتگوی خصوصی</span>
            </div>
        </header>
        <livewire:chat.messages :conversation-id="$conversationId" :key="'conversation-'.$conversationId" />
        @if ($canSend)
            @include('livewire.chat.composer')
        @else
            <div class="readonly"><span>ارسال پیام در این بخش توسط مدیر بسته شده است.</span></div>
        @endif
    </section>
</div>
