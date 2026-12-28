<section class="page">
    <header class="page-head">
        <div><span class="eyebrow">مدیریت سامانه</span><h1>پنل مدیریت</h1><p>کنترل کاربران، نقش‌ها، گفتگوها و امکانات چت</p></div>
    </header>

    <div class="stats">
        @foreach ($stats as $label => $value)
            <article class="stat"><b>{{ number_format($value) }}</b><span>{{ $label }}</span></article>
        @endforeach
    </div>

    <div class="quick">
        @can('users.manage')<a class="quick-link" href="{{ route('admin.users') }}"><strong>کاربران</strong><span>تغییر نقش، فعال و غیرفعال‌کردن حساب</span></a>@endcan
        @can('roles.manage')<a class="quick-link" href="{{ route('admin.roles') }}"><strong>نقش‌ها و دسترسی‌ها</strong><span>ساخت نقش و انتخاب اختیارات</span></a>@endcan
        @can('chats.view-any')<a class="quick-link" href="{{ route('admin.chats') }}"><strong>همهٔ گفتگوها</strong><span>مشاهدهٔ چت‌های خصوصی، گروه‌ها و کانال‌ها</span></a>@endcan
        @can('settings.manage')<a class="quick-link" href="{{ route('admin.chat-access') }}"><strong>دسترسی گفتگو</strong><span>بستن چت برای همه یا یک کاربر، در هر بخش</span></a>@endcan
    </div>

    <h2 class="section-title">امکانات سامانه</h2>
    <div class="card switches">
        @foreach ([
            ['login_enabled', 'ورود کاربران', 'با خاموش‌کردن، فقط کادر مدیریت می‌تواند وارد شود.'],
            ['registration_enabled', 'ثبت‌نام کاربر جدید', 'دکمهٔ ثبت‌نام و صفحهٔ آن بسته می‌شود.'],
            ['group_creation_enabled', 'ساخت گروه برای همه', 'در حالت خاموش فقط نقش‌های دارای اجازه می‌سازند.'],
            ['channel_creation_enabled', 'ساخت کانال برای همه', 'در حالت خاموش فقط نقش‌های دارای «ساخت کانال» می‌سازند.'],
            ['media_enabled', 'ارسال عکس و ویدیو', 'در حالت خاموش فقط نقش‌های دارای اجازه می‌فرستند.'],
        ] as [$key, $label, $hint])
            <div class="setting-row" wire:key="switch-{{ $key }}">
                <div><strong>{{ $label }}</strong><p>{{ $hint }}</p></div>
                @can('settings.manage')
                    <button type="button" class="switch {{ $settings->$key ? 'on' : '' }}" role="switch" aria-checked="{{ $settings->$key ? 'true' : 'false' }}" aria-label="{{ $label }}" wire:click="toggle('{{ $key }}')"><span></span></button>
                @else
                    <span class="badge {{ $settings->$key ? 'badge-ok' : 'badge-muted' }}">{{ $settings->$key ? 'فعال' : 'غیرفعال' }}</span>
                @endcan
            </div>
        @endforeach
    </div>

    @can('settings.manage')
        <h2 class="section-title">سرعت بروزرسانی چت</h2>
        <form class="card purge-card" wire:submit="savePolling">
            <p class="hint">هر چند ثانیه یک‌بار، هر بخش از چت از سرور خبر تازه می‌گیرد. عدد بزرگ‌تر = بار کمتر روی سرور و تأخیر بیشتر. عدد صفر = خاموش‌کردن بروزرسانی خودکار آن بخش.</p>
            <div class="purge-grid">
                @foreach (array_keys(\App\Models\ChatSetting::POLL_COLUMNS) as $scope)
                    @php($pollLabel = ['private' => 'گفتگوی خصوصی', 'group' => 'گروه‌ها', 'channel' => 'کانال‌ها', 'sidebar' => 'منوها (فهرست کنار صفحه)'][$scope])
                    <label class="field" wire:key="poll-{{ $scope }}">
                        <span>{{ $pollLabel }} (ثانیه)</span>
                        <input class="input" type="number" min="{{ \App\Models\ChatSetting::POLL_MIN }}" max="{{ \App\Models\ChatSetting::POLL_MAX }}" wire:model="pollSeconds.{{ $scope }}" dir="ltr">
                        @error('pollSeconds.'.$scope)<small class="error">{{ $message }}</small>@enderror
                    </label>
                @endforeach
            </div>
            <div class="purge-actions">
                <button class="btn btn-primary" type="submit">ذخیره</button>
            </div>
        </form>

        <h2 class="section-title">پاک‌سازی خودکار پیام‌ها</h2>
        <form class="card purge-card" wire:submit="savePurge">
            <div class="setting-row">
                <div><strong>فعال‌بودن پاک‌سازی زمان‌دار</strong><p>وقتی زمان برسد، همهٔ پیام‌ها (خصوصی و گروه، از هر کسی) برای همیشه پاک می‌شوند.</p></div>
                <button type="button" class="switch {{ $purgeEnabled ? 'on' : '' }}" role="switch" aria-checked="{{ $purgeEnabled ? 'true' : 'false' }}" aria-label="پاک‌سازی زمان‌دار" wire:click="$toggle('purgeEnabled')"><span></span></button>
            </div>

            <div class="purge-grid">
                <label class="field"><span>زمان پاک‌سازی</span>
                    <input class="input" type="datetime-local" wire:model="purgeAt">
                    @error('purgeAt')<small class="error">{{ $message }}</small>@enderror
                </label>
                <label class="field"><span>تکرار</span>
                    <select class="select" wire:model="purgeEvery">
                        @foreach ([0 => 'فقط یک‌بار', 1 => 'هر ۱ ساعت', 6 => 'هر ۶ ساعت', 12 => 'هر ۱۲ ساعت', 24 => 'هر روز', 72 => 'هر ۳ روز', 168 => 'هر هفته', 720 => 'هر ۳۰ روز'] as $hours => $label)
                            <option value="{{ $hours }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('purgeEvery')<small class="error">{{ $message }}</small>@enderror
                </label>
            </div>
            <p class="hint">ساعت فعلی به وقت ایران: <span dir="ltr">{{ \App\Support\ChatTime::now() }} ({{ \App\Support\ChatTime::TIMEZONE }})</span> — زمان بالا را هم به همین ساعت وارد کن.</p>

            <div class="setting-row">
                <div><strong>نمایش شمارندهٔ زمان به همه</strong><p>نواری بالای صفحه که می‌گوید چقدر تا پاک‌شدن پیام‌ها مانده است.</p></div>
                <button type="button" class="switch {{ $purgeShow ? 'on' : '' }}" role="switch" aria-checked="{{ $purgeShow ? 'true' : 'false' }}" aria-label="نمایش شمارنده" wire:click="$toggle('purgeShow')"><span></span></button>
            </div>

            <div class="purge-actions">
                <button class="btn btn-primary" type="submit">ذخیره</button>
                <button class="btn btn-danger" type="button" wire:click="purgeNow" wire:confirm="همهٔ پیام‌ها همین حالا برای همیشه پاک می‌شوند. مطمئنی؟">پاک‌سازی همین حالا</button>
            </div>
        </form>
    @endcan
</section>
