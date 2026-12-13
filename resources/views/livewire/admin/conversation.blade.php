<section class="page page-narrow">
    <header class="page-head">
        <div><span class="eyebrow">مشاهدهٔ مدیر</span><h1>{{ $conversation->userOne->name }} ↔ {{ $conversation->userTwo->name }}</h1><p>از جدیدترین پیام‌ها؛ برای قدیمی‌ترها صفحهٔ بعد را باز کن.</p></div>
    </header>
    <div class="card transcript">
        @include('livewire.chat.message-list', ['route' => 'media.direct', 'showSender' => true])
    </div>
    {{ $page->links() }}
</section>
