<section class="admin-page" dir="rtl">
    <header class="admin-heading">
        <div><span class="eyebrow">گفتگوی گروهی</span>
            <h1>گروه‌های من</h1></div>@role('admin')<a href="{{ route('admin.dashboard') }}">پنل مدیریت</a>@endrole
    </header>
    @if($canCreate)
        <form class="group-create" wire:submit="createGroup"><h2>ساخت گروه</h2><label>نام گروه<input wire:model="name"
                                                                                                     maxlength="100"
                                                                                                     required></label>@error('name')
            <p class="message-error">{{ $message }}</p>@enderror<label>افزودن اعضا<select wire:model="members" multiple
                                                                                          size="5">@foreach($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach</select></label>
            <button class="send-button" type="submit">ساخت گروه</button>
        </form>
    @else
        <p class="admin-note">ساخت گروه توسط مدیر غیرفعال شده است.</p>
    @endif
    <div class="admin-chat-list">@forelse($groups as $group)
            <a href="{{ route('groups.show',$group) }}">
                <article><strong>{{ $group->name }}</strong><span>{{ $group->members_count }} عضو</span></article>
            </a>
        @empty
            <p>هنوز عضو گروهی نیستی.</p>
        @endforelse</div>
</section>
