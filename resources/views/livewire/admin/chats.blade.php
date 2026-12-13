<section class="page">
    <header class="page-head">
        <div><span class="eyebrow">دسترسی مدیر</span><h1>همهٔ گفتگوها</h1><p>فقط مشاهده؛ پیام‌ها در این بخش تغییر نمی‌کنند.</p></div>
        <div class="search search-inline">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ match ($tab) { 'groups' => 'نام گروه', 'channels' => 'نام کانال', default => 'نام یکی از کاربران' } }}" aria-label="جستجو">
        </div>
    </header>

    <div class="tabs tabs-page" role="tablist">
        <button type="button" role="tab" class="tab {{ $tab === 'direct' ? 'is-active' : '' }}" wire:click="setTab('direct')">گفتگوهای خصوصی</button>
        <button type="button" role="tab" class="tab {{ $tab === 'groups' ? 'is-active' : '' }}" wire:click="setTab('groups')">گروه‌ها</button>
        <button type="button" role="tab" class="tab {{ $tab === 'channels' ? 'is-active' : '' }}" wire:click="setTab('channels')">کانال‌ها</button>
    </div>

    <div class="rows">
        @if ($direct)
            @forelse ($direct as $conversation)
                <a wire:key="direct-{{ $conversation->id }}" class="row" href="{{ route('admin.conversations.show', $conversation) }}">
                    <div class="row-main">
                        <strong>{{ $conversation->userOne->name }} ↔ {{ $conversation->userTwo->name }}</strong>
                        <p>{{ $conversation->latestMessage ? $conversation->latestMessage->sender->name.': '.(filled($conversation->latestMessage->body) ? \Illuminate\Support\Str::limit($conversation->latestMessage->body, 80) : '📎 پیوست') : '' }}</p>
                    </div>
                    <span class="badge">{{ $conversation->messages_count }} پیام</span>
                </a>
            @empty
                <div class="card empty">گفتگویی پیدا نشد.</div>
            @endforelse
            {{ $direct->links() }}
        @elseif ($groups)
            @forelse ($groups as $group)
                <a wire:key="group-{{ $group->id }}" class="row" href="{{ route('groups.show', $group) }}">
                    <div class="row-main">
                        <strong>{{ $group->name }}</strong>
                        <p>سازنده: {{ $group->owner?->name ?? '—' }}@if ($group->latestMessage) · آخرین پیام از {{ $group->latestMessage->sender->name }}@endif</p>
                    </div>
                    <span class="badge">{{ $group->members_count }} عضو · {{ $group->messages_count }} پیام</span>
                </a>
            @empty
                <div class="card empty">گروهی پیدا نشد.</div>
            @endforelse
            {{ $groups->links() }}
        @else
            @forelse ($channels as $channel)
                <a wire:key="channel-{{ $channel->id }}" class="row" href="{{ route('channels.show', $channel) }}">
                    <div class="row-main">
                        <strong>{{ $channel->name }}</strong>
                        <p>سازنده: {{ $channel->owner?->name ?? '—' }}@if ($channel->latestMessage) · آخرین پیام از {{ $channel->latestMessage->sender->name }}@endif</p>
                    </div>
                    <span class="badge">{{ $channel->members_count }} عضو · {{ $channel->messages_count }} پیام</span>
                </a>
            @empty
                <div class="card empty">کانالی پیدا نشد.</div>
            @endforelse
            {{ $channels->links() }}
        @endif
    </div>
</section>
