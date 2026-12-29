<div class="workspace has-conversation">
    <livewire:chat.sidebar active-type="group" :active-id="$groupId" :key="'side-group-'.$groupId" />
    <section class="panel">
        <header class="panel-head">
            <x-avatar :name="$group->name" :photo="$group->avatarUrl()" size="lg" :group="true" />
            <div class="panel-title">
                <strong>{{ $group->name }}</strong>
                <span>{{ $members->count() }} عضو</span>
            </div>
            <button type="button" class="icon-btn" wire:click="toggleInfo" aria-label="اطلاعات گروه" title="اطلاعات گروه">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/></svg>
            </button>
        </header>

        <livewire:groups.messages :group-id="$groupId" :key="'group-messages-'.$groupId" />

        @if ($isMember && $canSend)
            @include('livewire.chat.composer')
        @elseif ($isMember)
            <div class="readonly"><span>ارسال پیام در این بخش توسط مدیر بسته شده است.</span></div>
        @else
            <div class="readonly">
                <span>فقط مشاهده — تو عضو این گروه نیستی.</span>
                @if ($canManageMembers)<button type="button" class="btn btn-primary btn-sm" wire:click="joinGroup">عضو شدن</button>@endif
            </div>
        @endif

        @if ($showInfo)
            <aside class="drawer" aria-label="اطلاعات گروه">
                <header class="drawer-head">
                    <strong>اطلاعات گروه</strong>
                    <button type="button" class="icon-btn icon-btn-sm" wire:click="toggleInfo" aria-label="بستن">×</button>
                </header>

                @if ($canRename)
                    <div class="drawer-block avatar-edit">
                        <x-avatar :name="$group->name" :photo="$group->avatarUrl()" size="xl" :group="true" />
                        <div>
                            <label class="btn btn-ghost btn-sm" for="group-image-input">تغییر تصویر</label>
                            <input class="visually-hidden" id="group-image-input" type="file" accept="image/*" wire:model="groupImage">
                            @if ($group->image)<button type="button" class="btn btn-ghost btn-sm" wire:click="removeGroupImage">حذف تصویر</button>@endif
                            <small class="hint" wire:loading wire:target="groupImage">در حال بارگذاری…</small>
                            @error('groupImage')<small class="error">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    <form class="drawer-block" wire:submit="rename">
                        <label class="field">
                            <span>نام گروه</span>
                            <input class="input" wire:model="newName" maxlength="100" required>
                            @error('newName')<small class="error">{{ $message }}</small>@enderror
                        </label>
                        <button type="submit" class="btn btn-primary btn-sm">ذخیرهٔ نام</button>
                    </form>
                @endif

                <div class="drawer-block">
                    <div class="drawer-title">اعضا ({{ $members->count() }})</div>
                    @foreach ($members as $member)
                        <div class="member" wire:key="member-{{ $member->id }}">
                            <x-avatar :user="$member" size="sm" />
                            <span class="member-name">{{ $member->name }}</span>
                            @if ($group->isOwner($member))<span class="badge">سازنده</span>@endif
                            @if ($canManageMembers && ! $group->isOwner($member))
                                <button type="button" class="btn btn-danger btn-sm" wire:click="removeMember({{ $member->id }})" wire:confirm="«{{ $member->name }}» از گروه حذف شود؟">حذف</button>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if ($canManageMembers)
                    <form class="drawer-block" wire:submit="addMember">
                        <label class="field">
                            <span>افزودن عضو</span>
                            <select class="select" wire:model="inviteUserId">
                                <option value="">انتخاب کاربر…</option>
                                @foreach ($invitable as $candidate)<option value="{{ $candidate->id }}">{{ $candidate->name }}</option>@endforeach
                            </select>
                            @error('inviteUserId')<small class="error">{{ $message }}</small>@enderror
                        </label>
                        <button type="submit" class="btn btn-primary btn-sm">افزودن</button>
                    </form>
                    @if (auth()->user()->hasRole('admin') && $invitable->isNotEmpty())
                        <div class="drawer-block">
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="addAllMembers" wire:confirm="همهٔ کاربرانی که عضو گروه نیستند به گروه اضافه شوند؟">افزودن همه</button>
                        </div>
                    @endif
                @endif

                <div class="drawer-block drawer-danger">
                    @if ($canLeave)<button type="button" class="btn btn-ghost" wire:click="leave" wire:confirm="از گروه خارج می‌شوی؟">ترک گروه</button>@endif
                    @if ($canDelete)<button type="button" class="btn btn-danger" wire:click="deleteGroup" wire:confirm="گروه و همهٔ پیام‌هایش برای همیشه حذف می‌شود. مطمئنی؟">حذف گروه</button>@endif
                </div>
            </aside>
        @endif
    </section>
</div>
