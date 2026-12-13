<section class="chat-panel">
    <div class="panel-heading">
        <div class="eyebrow">پیام‌های شما</div>
        <h1>گفتگوها</h1>
        <p>برای شروع، یکی از کاربران را انتخاب کن.</p>
    </div>
    <div class="search-wrap">
        <input type="search" wire:model.live.debounce.250ms="search" placeholder="جستجوی مخاطب" aria-label="جستجوی مخاطب">
    </div>
    <div class="contact-list">
        @forelse ($users as $user)
            <a wire:key="contact-{{ $user->id }}" class="contact-link {{ (int) $activeUserId === (int) $user->id ? 'is-active' : '' }}" href="{{ route('chat.show', $user->uuid) }}">
                <div class="contact">
                    <x-avatar :user="$user" />
                    <div class="contact-meta">
                        <p class="contact_name">{{ $user->name }}</p>
                        <div class="contact-last">{{ $lastMessages[$user->id] ?? 'برای شروع گفتگو انتخابش کن' }}</div>
                    </div>
                </div>
            </a>
        @empty
            <div class="empty-state">هنوز کاربر دیگری ثبت‌نام نکرده است.</div>
        @endforelse
    </div>
</section>
