<section class="page">
    <header class="page-head">
        <div>
            <span class="eyebrow">کنترل گفتگو</span>
            <h1>دسترسی گفتگو</h1>
            <p>برای همه یا یک کاربر، در هر بخش جدا مشخص کن که بتواند بنویسد یا نه.</p>
        </div>
    </header>

    <h2 class="section-title">بستن ارسال برای همه</h2>
    <div class="card switches">
        @foreach ($scopes as $scope => $label)
            <div class="setting-row" wire:key="scope-{{ $scope }}">
                <div>
                    <strong>{{ $label }}</strong>
                    @if ($scope === 'all')
                        <p>با خاموش‌کردن، ارسال پیام در همهٔ بخش‌ها بسته می‌شود. خواندن پیام‌ها آزاد می‌ماند.</p>
                    @else
                        <p>با خاموش‌کردن، همه در این بخش فقط می‌خوانند. نقش‌های دارای اجازهٔ ارسال هنگام بسته‌بودن می‌توانند بنویسند.</p>
                    @endif
                    @if ($scope !== 'all' && ! $open['all'])
                        <p><span class="badge badge-muted">تا وقتی «همه‌جا» بسته است، این بخش هم بسته می‌ماند.</span></p>
                    @endif
                </div>
                <button type="button" class="switch {{ $open[$scope] ? 'on' : '' }}" role="switch" aria-checked="{{ $open[$scope] ? 'true' : 'false' }}" aria-label="ارسال پیام برای همه در {{ $label }}" wire:click="toggleScope('{{ $scope }}')"><span></span></button>
            </div>
        @endforeach
    </div>

    <h2 class="section-title">بلاک کردن کاربران</h2>
    <div class="card switches">
        <div class="setting-row" wire:key="block-feature">
            <div>
                <strong>امکان بلاک کردن برای همه</strong>
                <p>وقتی روشن است، هر کاربر می‌تواند در گفتگوی خصوصی طرف مقابل را بلاک کند یا بلاک را بردارد. وقتی خاموش است، بلاک‌ها اثری ندارند.</p>
            </div>
            <button type="button" class="switch {{ $blockEnabled ? 'on' : '' }}" role="switch" aria-checked="{{ $blockEnabled ? 'true' : 'false' }}" aria-label="امکان بلاک کردن کاربران" wire:click="toggleBlocking"><span></span></button>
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
