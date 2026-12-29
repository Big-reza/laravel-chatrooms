<div class="workspace has-conversation">
    <livewire:chat.sidebar active-type="channel" :active-id="$channelId" :key="'side-channel-'.$channelId" />
    <section class="panel channel-panel">
        <header class="channel-head">
            <div class="channel-cover" aria-hidden="true">#</div>
            <div class="panel-title">
                <strong>{{ $channel->name }}</strong>
                <span>{{ $channel->description ?: 'کانال عمومی' }} · {{ $members->count() }} عضو</span>
            </div>
            @if (! $isMember)
                <button type="button" class="btn btn-primary btn-sm" wire:click="join">عضویت</button>
            @else
                <span class="badge badge-ok">عضو</span>
            @endif
            <button type="button" class="icon-btn" wire:click="toggleInfo" aria-label="اطلاعات کانال" title="اطلاعات کانال">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/></svg>
            </button>
        </header>

        <livewire:channels.messages :channel-id="$channelId" :key="'channel-messages-'.$channelId" />

        @if ($canSend)
            @include('livewire.chat.composer')
        @elseif (! $isMember)
            <div class="readonly">
                <span>فقط مشاهده — برای نوشتن، عضو کانال شو.</span>
                <button type="button" class="btn btn-primary btn-sm" wire:click="join">عضو شدن</button>
            </div>
        @else
            <div class="readonly"><span>ارسال پیام در این بخش توسط مدیر بسته شده است.</span></div>
        @endif

        @if ($showInfo)
            <aside class="drawer" aria-label="اطلاعات کانال">
                <header class="drawer-head">
                    <strong>اطلاعات کانال</strong>
                    <button type="button" class="icon-btn icon-btn-sm" wire:click="toggleInfo" aria-label="بستن">×</button>
                </header>

                @if ($canManage)
                    <div class="drawer-block avatar-edit">
                        <div class="channel-cover channel-cover-sm" aria-hidden="true">#</div>
                        <div>
                            <label class="btn btn-ghost btn-sm" for="channel-image-input">تغییر تصویر</label>
                            <input class="visually-hidden" id="channel-image-input" type="file" accept="image/*" wire:model="channelImage">
                            @if ($channel->image)<button type="button" class="btn btn-ghost btn-sm" wire:click="removeChannelImage">حذف تصویر</button>@endif
                            <small class="hint" wire:loading wire:target="channelImage">در حال بارگذاری…</small>
                            @error('channelImage')<small class="error">{{ $message }}</small>@enderror
                        </div>
                    </div>
                    <form class="drawer-block" wire:submit="saveInfo">
                        <label class="field">
                            <span>نام کانال</span>
                            <input class="input" wire:model="newName" maxlength="100" required>
                            @error('newName')<small class="error">{{ $message }}</small>@enderror
                        </label>
                        <label class="field">
                            <span>توضیح کانال</span>
                            <input class="input" wire:model="newDescription" maxlength="255">
                            @error('newDescription')<small class="error">{{ $message }}</small>@enderror
                        </label>
                        <button type="submit" class="btn btn-primary btn-sm">ذخیرهٔ اطلاعات</button>
                    </form>
                @endif

                <div class="drawer-block">
                    <div class="drawer-title">اعضا ({{ $members->count() }})</div>
                    @foreach ($members as $member)
                        <div class="member" wire:key="channel-member-{{ $member->id }}">
                            <x-avatar :user="$member" size="sm" />
                            <span class="member-name">{{ $member->name }}</span>
                            @if ($channel->isOwner($member))<span class="badge">سازنده</span>@endif
                            @if ($canManage && ! $channel->isOwner($member))
                                <button type="button" class="btn btn-danger btn-sm" wire:click="removeMember({{ $member->id }})" wire:confirm="«{{ $member->name }}» از کانال حذف شود؟">حذف</button>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if ($canManage)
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
                            <button type="button" class="btn btn-ghost btn-sm" wire:click="addAllMembers" wire:confirm="همهٔ کاربرانی که عضو کانال نیستند به کانال اضافه شوند؟">افزودن همه</button>
                        </div>
                    @endif
                @endif

                <div class="drawer-block drawer-danger">
                    @if ($isMember && ! $channel->isOwner(auth()->user()))
                        <button type="button" class="btn btn-ghost" wire:click="leave" wire:confirm="از کانال خارج می‌شوی؟">خروج از کانال</button>
                    @endif
                    @if ($channel->canDelete(auth()->user()))
                        <button type="button" class="btn btn-danger" wire:click="deleteChannel" wire:confirm="کانال و همهٔ پیام‌هایش برای همیشه حذف می‌شود. مطمئنی؟">حذف کانال</button>
                    @endif
                </div>
            </aside>
        @endif
    </section>
</div>
