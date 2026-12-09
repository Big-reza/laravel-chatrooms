<section class="page">
    <header class="page-head">
        <div><span class="eyebrow">نقش‌ها</span><h1>مدیریت کاربران</h1></div>
        <div class="search search-inline">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="جستجوی نام یا ایمیل" aria-label="جستجو">
        </div>
    </header>

    <div class="card table-wrap">
        <table class="table">
            <thead><tr><th>کاربر</th><th>نقش</th><th>وضعیت</th></tr></thead>
            <tbody>
            @forelse ($users as $user)
                @php($locked = $user->is(auth()->user()) || ($user->hasRole('admin') && ! auth()->user()->hasRole('admin')))
                <tr wire:key="user-{{ $user->id }}">
                    <td>
                        <div class="cell-user">
                            <x-avatar :user="$user" size="sm" />
                            <div><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></div>
                        </div>
                    </td>
                    <td>
                        @if ($locked)
                            <span class="badge">{{ \App\Support\Access::roleLabel($user->roles->first()?->name ?? 'user') }}</span>
                        @else
                            <select class="select select-sm" aria-label="نقش {{ $user->name }}" wire:change="setRole({{ $user->id }}, $event.target.value)">
                                @foreach ($roles as $role)
                                    <option value="{{ $role }}" @selected($user->hasRole($role) || ($role === 'user' && $user->roles->isEmpty()))>{{ \App\Support\Access::roleLabel($role) }}</option>
                                @endforeach
                            </select>
                        @endif
                    </td>
                    <td>
                        @if ($locked)
                            <span class="badge badge-ok">فعال</span>
                        @else
                            <button type="button" class="switch {{ $user->is_active ? 'on' : '' }}" role="switch" aria-checked="{{ $user->is_active ? 'true' : 'false' }}" aria-label="فعال بودن {{ $user->name }}" wire:click="toggleActive({{ $user->id }})"><span></span></button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="3"><div class="empty">کاربری پیدا نشد.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</section>
