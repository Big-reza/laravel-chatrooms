<aside class="side" @if (! $creating && ! $creatingChannel && $pollSeconds > 0) wire:poll.{{ $pollSeconds }}s="poll" @endif>
    <header class="side-head">
        <div class="tabs" role="tablist">
            <button type="button" role="tab" aria-selected="{{ $tab === 'chats' ? 'true' : 'false' }}" class="tab {{ $tab === 'chats' ? 'is-active' : '' }}" wire:click="$set('tab', 'chats')">گفتگوها</button>
            <button type="button" role="tab" aria-selected="{{ $tab === 'groups' ? 'true' : 'false' }}" class="tab {{ $tab === 'groups' ? 'is-active' : '' }}" wire:click="$set('tab', 'groups')">گروه‌ها</button>
            <button type="button" role="tab" aria-selected="{{ $tab === 'channels' ? 'true' : 'false' }}" class="tab {{ $tab === 'channels' ? 'is-active' : '' }}" wire:click="$set('tab', 'channels')">کانال‌ها</button>
        </div>
        @unless ($creating || $creatingChannel)
            <div class="search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" wire:model.live.debounce.250ms="search" placeholder="{{ match ($tab) { 'groups' => 'جستجوی گروه', 'channels' => 'جستجوی کانال', default => 'جستجوی کاربر یا گفتگو' } }}" aria-label="جستجو">
            </div>
        @endunless
    </header>

    @if ($creating)
        <form class="create" wire:submit="createGroup">
            <h3>گروه جدید</h3>
            <label class="field">
                <span>نام گروه</span>
                <input class="input" wire:model="groupName" maxlength="100" required autofocus>
                @error('groupName')<small class="error">{{ $message }}</small>@enderror
            </label>
            <div class="field">
                <span>اعضا</span>
                <input class="input" type="search" wire:model.live.debounce.250ms="memberSearch" placeholder="جستجوی کاربر">
                <div class="pick-list">
                    @forelse ($candidates as $candidate)
                        <label class="pick" wire:key="pick-{{ $candidate->id }}">
                            <input type="checkbox" value="{{ $candidate->id }}" wire:model="groupMembers">
                            <x-avatar :user="$candidate" size="sm" />
                            <span>{{ $candidate->name }}</span>
                        </label>
                    @empty
                        <p class="hint">کاربری پیدا نشد.</p>
                    @endforelse
                </div>
                @error('groupMembers.*')<small class="error">{{ $message }}</small>@enderror
                @if (auth()->user()->hasRole('admin'))
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="selectAllGroupMembers">افزودن همه</button>
                @endif
            </div>
            <div class="actions">
                <button type="button" class="btn btn-ghost" wire:click="cancelCreate">انصراف</button>
                <button type="submit" class="btn btn-primary">ساخت گروه</button>
            </div>
        </form>
    @elseif ($creatingChannel)
        <form class="create" wire:submit="createChannel">
            <h3>کانال جدید</h3>
            <label class="field">
                <span>نام کانال</span>
                <input class="input" wire:model="channelName" maxlength="100" required autofocus>
                @error('channelName')<small class="error">{{ $message }}</small>@enderror
            </label>
            <label class="field">
                <span>توضیح کانال (اختیاری)</span>
                <input class="input" wire:model="channelDescription" maxlength="255">
                @error('channelDescription')<small class="error">{{ $message }}</small>@enderror
            </label>
            <div class="field">
                <span>اعضا</span>
                <input class="input" type="search" wire:model.live.debounce.250ms="memberSearch" placeholder="جستجوی کاربر">
                <div class="pick-list">
                    @forelse ($candidates as $candidate)
                        <label class="pick" wire:key="channel-pick-{{ $candidate->id }}">
                            <input type="checkbox" value="{{ $candidate->id }}" wire:model="channelMembers">
                            <x-avatar :user="$candidate" size="sm" />
                            <span>{{ $candidate->name }}</span>
                        </label>
                    @empty
                        <p class="hint">کاربری پیدا نشد.</p>
                    @endforelse
                </div>
                @error('channelMembers.*')<small class="error">{{ $message }}</small>@enderror
                @if (auth()->user()->hasRole('admin'))
                    <button type="button" class="btn btn-ghost btn-sm" wire:click="selectAllChannelMembers">افزودن همه</button>
                @endif
            </div>
            <p class="hint">کانال عمومی است؛ همه پیام‌ها را می‌خوانند و اعضا می‌نویسند.</p>
            <div class="actions">
                <button type="button" class="btn btn-ghost" wire:click="cancelCreateChannel">انصراف</button>
                <button type="submit" class="btn btn-primary">ساخت کانال</button>
            </div>
        </form>
    @elseif ($tab === 'chats')
        <div class="list">
            @foreach ($recent as $row)
                @php($u = $row['user'])
                <a wire:key="chat-{{ $u->id }}" wire:navigate class="item {{ $activeType === 'user' && $activeId === (int) $u->id ? 'is-active' : '' }}" href="{{ route('chat.show', $u->uuid) }}">
                    <x-avatar :user="$u" />
                    <div class="item-body">
                        <div class="item-top"><strong>{{ $u->name }}@if ($row['unread'])<span class="dot" aria-label="پیام جدید"></span>@endif</strong><time>{{ $this->stamp($row['at']) }}</time></div>
                        <p>{{ $row['preview'] }}</p>
                    </div>
                </a>
            @endforeach

            @if ($others->isNotEmpty())
                <div class="list-title">{{ $recent->isEmpty() ? 'شروع گفتگو' : 'سایر کاربران' }}</div>
                @foreach ($others as $u)
                    <a wire:key="user-{{ $u->id }}" wire:navigate class="item {{ $activeType === 'user' && $activeId === (int) $u->id ? 'is-active' : '' }}" href="{{ route('chat.show', $u->uuid) }}">
                        <x-avatar :user="$u" />
                        <div class="item-body"><div class="item-top"><strong>{{ $u->name }}</strong></div><p>برای شروع گفتگو بزن</p></div>
                    </a>
                @endforeach
            @endif

            @if ($recent->isEmpty() && $others->isEmpty())
                <div class="empty">کاربری پیدا نشد.</div>
            @endif
        </div>
    @elseif ($tab === 'groups')
        <div class="list">
            @if ($canCreate)
                <button type="button" class="new-group" wire:click="startCreate">
                    <span class="new-group-icon">+</span> ساخت گروه جدید
                </button>
            @endif
            @forelse ($groups as $group)
                <a wire:key="group-{{ $group->id }}" wire:navigate class="item {{ $activeType === 'group' && $activeId === (int) $group->id ? 'is-active' : '' }}" href="{{ route('groups.show', $group) }}">
                    <x-avatar :name="$group->name" :photo="$group->avatarUrl()" :group="true" />
                    <div class="item-body">
                        <div class="item-top"><strong>{{ $group->name }}@if ($this->isUnread('group', (int) $group->id, $group->latestMessage))<span class="dot" aria-label="پیام جدید"></span>@endif</strong><time>{{ $this->stamp($group->latestMessage?->created_at) }}</time></div>
                        <p>{{ $group->latestMessage ? ($group->latestMessage->sender?->name.': '.(filled($group->latestMessage->body) ? \Illuminate\Support\Str::limit(\App\Support\ChatMarkup::plain($group->latestMessage->body), 50) : '📎 پیوست')) : $group->members_count.' عضو' }}</p>
                    </div>
                </a>
            @empty
                <div class="empty">هنوز عضو گروهی نیستی.</div>
            @endforelse
        </div>
    @else
        <div class="list">
            @if ($canCreateChannel)
                <button type="button" class="new-group" wire:click="startCreateChannel">
                    <span class="new-group-icon">#</span> ساخت کانال جدید
                </button>
            @endif
            @forelse ($channels as $channel)
                <a wire:key="channel-{{ $channel->id }}" wire:navigate class="item {{ $activeType === 'channel' && $activeId === (int) $channel->id ? 'is-active' : '' }}" href="{{ route('channels.show', $channel) }}">
                    <x-avatar :name="$channel->name" :photo="$channel->avatarUrl()" :group="true" />
                    <div class="item-body">
                        <div class="item-top"><strong>{{ $channel->name }}@if ($channel->is_member && $this->isUnread('channel', (int) $channel->id, $channel->latestMessage))<span class="dot" aria-label="پیام جدید"></span>@endif</strong><time>{{ $this->stamp($channel->latestMessage?->created_at) }}</time></div>
                        <p>{{ $channel->description ?: ($channel->latestMessage ? ($channel->latestMessage->sender?->name.': '.(filled($channel->latestMessage->body) ? \Illuminate\Support\Str::limit(\App\Support\ChatMarkup::plain($channel->latestMessage->body), 50) : '📎 پیوست')) : $channel->members_count.' عضو') }}</p>
                    </div>
                    @if ($channel->is_member)<span class="badge badge-muted">عضو</span>@endif
                </a>
            @empty
                <div class="empty">هنوز کانالی ساخته نشده است.</div>
            @endforelse
        </div>
    @endif
</aside>
