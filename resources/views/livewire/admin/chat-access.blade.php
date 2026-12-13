<section class="page">
    <header class="page-head">
        <div>
            <span class="eyebrow">کنترل گفتگو</span>
            <h1>دسترسی گفتگو</h1>
            <p>چت را برای همه یا یک کاربر ببند و مشخص کن در کدام بخش نتواند بنویسد.</p>
        </div>
    </header>

    <div class="card switches">
        <div class="setting-row">
            <div>
                <strong>چت برای همه باز است</strong>
                <p>با خاموش‌کردن، فقط مدیر اصلی و نقش‌های دارای «ارسال پیام حتی وقتی چت بسته است» می‌توانند بنویسند. خواندن پیام‌ها برای همه آزاد است.</p>
            </div>
            <button type="button" class="switch {{ $chatOpen ? 'on' : '' }}" role="switch" aria-checked="{{ $chatOpen ? 'true' : 'false' }}" aria-label="باز بودن چت برای همه" wire:click="toggleChatOpen"><span></span></button>
        </div>
    </div>

    <h2 class="section-title">محدودیت هر کاربر</h2>
    <div class="search search-inline access-search">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="جستجوی نام یا ایمیل" aria-label="جستجو">
    </div>

    <div class="card table-wrap access-table">
        <table class="table">
            <thead>
                <tr>
                    <th>کاربر</th>
                    @foreach ($scopes as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @forelse ($users as $user)
                <tr wire:key="access-user-{{ $user->id }}">
                    <td>
                        <div class="cell-user">
                            <x-avatar :user="$user" size="sm" />
                            <div><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></div>
                        </div>
                    </td>
                    @if ($user->hasRole('admin'))
                        <td colspan="{{ count($scopes) }}"><span class="badge badge-ok">دسترسی کامل</span></td>
                    @else
                        @foreach ($scopes as $scope => $label)
                            @php($closed = $user->restrictions->contains('scope', $scope))
                            <td>
                                <button type="button" class="chip {{ $closed ? 'is-closed' : '' }}" aria-pressed="{{ $closed ? 'true' : 'false' }}" aria-label="{{ $label }} {{ $user->name }}" wire:click="toggleRestriction({{ $user->id }}, '{{ $scope }}')">
                                    {{ $closed ? 'بسته' : 'باز' }}
                                </button>
                            </td>
                        @endforeach
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ count($scopes) + 1 }}"><div class="empty">کاربری پیدا نشد.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</section>
