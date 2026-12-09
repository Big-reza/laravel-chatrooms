<section class="page">
    <header class="page-head">
        <div><span class="eyebrow">دسترسی‌ها</span><h1>نقش‌ها</h1><p>هر نقش مجموعه‌ای از اجازه‌هاست؛ نقش را به کاربر بده تا همان امکانات را داشته باشد.</p></div>
        <button type="button" class="btn btn-primary" wire:click="create">نقش جدید</button>
    </header>

    <div class="roles-layout">
        <div class="role-list">
            @foreach ($roles as $role)
                <button type="button" wire:key="role-{{ $role->id }}" class="role-card {{ $editingId === $role->id ? 'is-active' : '' }}" wire:click="edit({{ $role->id }})">
                    <strong>{{ \App\Support\Access::roleLabel($role->name) }}</strong>
                    <span>{{ $role->name === 'admin' ? 'همهٔ اجازه‌ها' : $role->permissions_count.' اجازه' }} · {{ $role->users_count }} کاربر</span>
                </button>
            @endforeach
        </div>

        @if ($creating || $editingRole)
            @php($isAdminRole = $editingRole?->name === 'admin')
            @php($builtIn = $editingRole && \App\Support\Access::isBuiltIn($editingRole->name))
            <form class="card role-editor" wire:submit="save">
                <label class="field">
                    <span>نام نقش</span>
                    <input class="input" wire:model="name" maxlength="40" @disabled($builtIn) required>
                    @error('name')<small class="error">{{ $message }}</small>@enderror
                </label>

                @if ($isAdminRole)
                    <p class="hint">مدیر اصلی همیشه همهٔ اجازه‌ها را دارد و تغییر نمی‌کند.</p>
                @else
                    @foreach ($groups as $group => $permissions)
                        <fieldset class="perm-group">
                            <legend>{{ $group }}</legend>
                            @foreach ($permissions as $permission => $label)
                                <label class="perm" wire:key="perm-{{ $permission }}">
                                    <input type="checkbox" value="{{ $permission }}" wire:model="selected">
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endforeach
                    <p class="hint">برای دیدن پنل، اجازهٔ «ورود به پنل مدیریت» هم لازم است.</p>
                @endif

                <div class="actions">
                    @if ($editingRole && ! $builtIn)
                        <button type="button" class="btn btn-danger" wire:click="delete({{ $editingRole->id }})" wire:confirm="این نقش حذف شود؟ کاربران آن بدون نقش می‌مانند.">حذف نقش</button>
                    @endif
                    <button type="button" class="btn btn-ghost" wire:click="cancel">بستن</button>
                    @unless ($isAdminRole)<button type="submit" class="btn btn-primary">ذخیره</button>@endunless
                </div>
            </form>
        @else
            <div class="card empty">یک نقش را برای ویرایش انتخاب کن یا نقش جدید بساز.</div>
        @endif
    </div>
</section>
