<section class="page page-narrow">
    <header class="page-head">
        <div><span class="eyebrow">حساب کاربری</span><h1>تنظیمات</h1></div>
    </header>

    <div class="card block">
        <div class="avatar-edit">
            <x-avatar :user="$user" size="xl" />
            <div>
                <label class="btn btn-ghost btn-sm" for="avatar-input">تغییر تصویر</label>
                <input class="visually-hidden" id="avatar-input" type="file" accept="image/*" wire:model="avatar">
                @if ($user->image)<button type="button" class="btn btn-ghost btn-sm" wire:click="removeAvatar">حذف تصویر</button>@endif
                <small class="hint" wire:loading wire:target="avatar">در حال بارگذاری…</small>
                @error('avatar')<small class="error">{{ $message }}</small>@enderror
            </div>
        </div>
    </div>

    <form class="card block" wire:submit="updateProfileInformation">
        <h2>اطلاعات پروفایل</h2>
        <label class="field"><span>نام</span><input class="input" wire:model="name" required autocomplete="name">@error('name')<small class="error">{{ $message }}</small>@enderror</label>
        <label class="field"><span>ایمیل</span><input class="input" type="email" wire:model="email" required autocomplete="email" dir="ltr">@error('email')<small class="error">{{ $message }}</small>@enderror</label>
        <div class="actions"><button type="submit" class="btn btn-primary">ذخیره</button></div>
    </form>

    <livewire:settings.security />
    <livewire:settings.delete-user-form />
</section>
