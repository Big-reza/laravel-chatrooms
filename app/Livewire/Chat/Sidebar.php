<?php

namespace App\Livewire\Chat;

use App\Models\Channel;
use App\Models\ChannelMessage;
use App\Models\ChatRead;
use App\Models\ChatSetting;
use App\Models\Conversation;
use App\Models\Group;
use App\Models\GroupMessage;
use App\Models\Message;
use App\Models\User;
use App\Support\ChatMarkup;
use App\Support\ChatPurge;
use App\Support\ChatTime;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Left menu: private chats, groups and in-place group creation. */
class Sidebar extends Component
{
    #[Locked]
    public string $activeType = '';

    #[Locked]
    public int $activeId = 0;

    /** Fingerprint of everything the lists show; lets wire:poll skip identical re-renders. */
    #[Locked]
    public string $lastSignature = '';

    public string $tab = 'chats';

    public string $search = '';

    public bool $creating = false;

    public bool $creatingChannel = false;

    public string $channelName = '';

    public string $channelDescription = '';

    public string $groupName = '';

    public array $groupMembers = [];

    public array $channelMembers = [];

    public string $memberSearch = '';

    /** "scope-targetId" => last message id the user has read; filled on every render. */
    private array $readMarks = [];

    public function mount(string $activeType = '', int $activeId = 0): void
    {
        $this->activeType = $activeType;
        $this->activeId = $activeId;
        $this->tab = match (true) {
            $activeType === 'channel' => 'channels',
            $activeType === 'group',
            $activeType === '' && request()->query('tab') === 'groups' => 'groups',
            default => 'chats',
        };
    }

    public function startCreate(): void
    {
        abort_unless(auth()->user()->canCreateGroups(), 403);
        $this->reset('groupName', 'groupMembers', 'memberSearch');
        $this->resetValidation();
        $this->creatingChannel = false;
        $this->tab = 'groups';
        $this->creating = true;
    }

    public function cancelCreate(): void
    {
        $this->creating = false;
    }

    public function startCreateChannel(): void
    {
        abort_unless(auth()->user()->canCreateChannels(), 403);
        $this->reset('channelName', 'channelDescription', 'channelMembers', 'memberSearch');
        $this->resetValidation();
        $this->creating = false;
        $this->tab = 'channels';
        $this->creatingChannel = true;
    }

    public function cancelCreateChannel(): void
    {
        $this->creatingChannel = false;
    }

    public function createChannel(): void
    {
        $me = auth()->user();
        abort_unless($me->canCreateChannels(), 403);

        $data = $this->validate([
            'channelName' => ['required', 'string', 'min:2', 'max:100'],
            'channelDescription' => ['nullable', 'string', 'max:255'],
            'channelMembers' => ['array', 'max:200'],
            'channelMembers.*' => ['integer', Rule::exists('users', 'id')->where('is_active', true)],
        ], [], ['channelName' => 'نام کانال', 'channelDescription' => 'توضیح کانال']);

        $memberIds = collect($data['channelMembers'] ?? [])->map(fn ($id) => (int) $id)->push((int) $me->id)->unique()->values()->all();

        $channel = DB::transaction(function () use ($me, $data, $memberIds): Channel {
            $channel = Channel::query()->create([
                'created_by' => $me->id,
                'name' => trim($data['channelName']),
                'description' => filled($data['channelDescription'] ?? null) ? trim($data['channelDescription']) : null,
            ]);
            $channel->members()->sync($memberIds);

            return $channel;
        });

        $this->redirectRoute('channels.show', ['channel' => $channel->id]);
    }

    public function createGroup(): void
    {
        $me = auth()->user();
        abort_unless($me->canCreateGroups(), 403);

        $data = $this->validate([
            'groupName' => ['required', 'string', 'min:2', 'max:100'],
            'groupMembers' => ['array', 'max:200'],
            'groupMembers.*' => ['integer', Rule::exists('users', 'id')->where('is_active', true)],
        ], [], ['groupName' => 'نام گروه']);

        $memberIds = collect($data['groupMembers'])->map(fn ($id) => (int) $id)->push((int) $me->id)->unique()->values()->all();

        $group = DB::transaction(function () use ($me, $data, $memberIds): Group {
            $group = Group::query()->create(['created_by' => $me->id, 'name' => trim($data['groupName'])]);
            $group->members()->sync($memberIds);

            return $group;
        });

        $this->redirectRoute('groups.show', ['group' => $group->id]);
    }

    /** Main-admin shortcut: tick every active user (except me) in the new-group form. */
    public function selectAllGroupMembers(): void
    {
        abort_unless(auth()->user()->hasRole('admin'), 403);
        $this->groupMembers = User::query()
            ->whereKeyNot(auth()->id())
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** Main-admin shortcut: tick every active user (except me) in the new-channel form. */
    public function selectAllChannelMembers(): void
    {
        abort_unless(auth()->user()->hasRole('admin'), 403);
        $this->channelMembers = User::query()
            ->whereKeyNot(auth()->id())
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** Called by wire:poll. Re-renders only when a chat, group or user actually changed. */
    public function poll(): void
    {
        ChatPurge::runIfDue(); // the timed purge must still fire for people sitting on the menu

        // The admin turned the menu polling off while this page was open: render once so wire:poll drops out.
        if (ChatSetting::pollSeconds('sidebar') === 0) {
            return;
        }

        $signature = $this->signature();

        if ($signature === $this->lastSignature) {
            $this->skipRender();

            return;
        }

        $this->lastSignature = $signature;
    }

    /** A few cheap COUNT/MAX queries instead of building the whole menu again. */
    private function signature(): string
    {
        $myId = (int) auth()->id();

        $conversationIds = Conversation::query()
            ->where(fn ($q) => $q->where('user_one_id', $myId)->orWhere('user_two_id', $myId))
            ->select('id');
        $groupIds = auth()->user()->groups()->select('groups.id');

        $conversations = Conversation::query()->whereIn('id', $conversationIds)->toBase()
            ->selectRaw('count(*) as c, max(last_message_at) as m')->first();
        $messages = Message::query()->whereIn('conversation_id', $conversationIds)->toBase()
            ->selectRaw('count(*) as c, max(id) as m')->first();
        $groups = Group::query()->whereIn('id', $groupIds)->toBase()
            ->selectRaw('count(*) as c, max(updated_at) as m')->first();
        $groupMessages = GroupMessage::query()->whereIn('group_id', $groupIds)->toBase()
            ->selectRaw('count(*) as c, max(id) as m')->first();
        $members = DB::table('group_user')->whereIn('group_id', $groupIds)->count();
        $channelIds = auth()->user()->channels()->select('channels.id');
        $channels = Channel::query()->toBase()->selectRaw('count(*) as c, max(updated_at) as m')->first();
        $channelMessages = ChannelMessage::query()->whereIn('channel_id', $channelIds)->toBase()
            ->selectRaw('count(*) as c, max(id) as m')->first();
        $users = User::query()->where('is_active', true)->toBase()
            ->selectRaw('count(*) as c, max(updated_at) as m')->first();

        return md5(json_encode([$conversations, $messages, $groups, $groupMessages, $members, $channels, $channelMessages, $users]));
    }

    /** True when the newest message of this chat, group or channel is new for the user. */
    public function isUnread(string $scope, int $targetId, ?object $latest): bool
    {
        if (! $latest || (int) $latest->sender_id === (int) auth()->id()) {
            return false;
        }

        return (int) $latest->id > (int) ($this->readMarks[$scope.'-'.$targetId] ?? 0);
    }

    /** Short timestamp in Iran time: time for today, Jalali date otherwise. */
    public function stamp(?CarbonInterface $at): string
    {
        return ChatTime::stamp($at);
    }

    private function preview(?object $message, bool $withSender = false): string
    {
        if (! $message) {
            return '';
        }

        $text = filled($message->body) ? Str::limit(ChatMarkup::plain($message->body), 60) : '📎 پیوست';

        return $withSender && $message->sender ? $message->sender->name.': '.$text : $text;
    }

    public function render()
    {
        ChatPurge::runIfDue();
        $this->lastSignature = $this->signature();

        $me = auth()->user();
        $myId = (int) $me->id;
        $term = trim($this->search);

        $this->readMarks = ChatRead::query()->where('user_id', $myId)->get()
            ->mapWithKeys(fn (ChatRead $read): array => [$read->scope.'-'.$read->target_id => (int) $read->last_read_id])
            ->all();
        $matches = fn (string $name): bool => $term === '' || mb_stripos($name, $term) !== false;

        $recent = collect();
        $others = collect();
        $groups = collect();
        $channels = collect();
        $candidates = collect();

        if ($this->tab === 'chats') {
            $recent = Conversation::query()
                ->where(fn ($q) => $q->where('user_one_id', $myId)->orWhere('user_two_id', $myId))
                ->whereHas('messages')
                ->with(['userOne', 'userTwo', 'latestMessage'])
                ->orderByDesc('last_message_at')
                ->get()
                ->map(fn (Conversation $c) => [
                    'user' => $c->otherUser($myId),
                    'preview' => $this->preview($c->latestMessage),
                    'at' => $c->last_message_at ?? $c->latestMessage?->created_at,
                    'unread' => $this->isUnread('private', (int) $c->id, $c->latestMessage),
                ])
                ->filter(fn ($row) => $matches($row['user']->name))
                ->values();

            $others = User::query()
                ->whereKeyNot($myId)
                ->where('is_active', true)
                ->whereNotIn('id', Conversation::query()
                    ->where('user_one_id', $myId)->whereHas('messages')->pluck('user_two_id')
                    ->merge(Conversation::query()->where('user_two_id', $myId)->whereHas('messages')->pluck('user_one_id')))
                ->when($term !== '', fn ($q) => $q->where('name', 'like', '%'.$term.'%'))
                ->orderBy('name')
                ->limit(50)
                ->get();
        } elseif ($this->tab === 'groups') {
            $groups = $me->groups()
                ->with('latestMessage.sender:id,name')
                ->withCount('members')
                ->get()
                ->filter(fn (Group $g) => $matches($g->name))
                ->sortByDesc(fn (Group $g) => ($g->latestMessage?->created_at ?? $g->created_at)->getTimestamp())
                ->values();
        } else {
            $channels = Channel::query()
                ->with('latestMessage.sender:id,name')
                ->withCount('members')
                ->withExists(['members as is_member' => fn ($q) => $q->where('users.id', $myId)])
                ->withMax('messages as latest_at', 'created_at')
                ->when($term !== '', fn ($q) => $q->where('name', 'like', '%'.$term.'%'))
                ->orderByDesc('latest_at')
                ->orderByDesc('id')
                ->limit(100)
                ->get();
        }

        if ($this->creating || $this->creatingChannel) {
            $candidates = User::query()
                ->whereKeyNot($myId)
                ->where('is_active', true)
                ->when(trim($this->memberSearch) !== '', fn ($q) => $q->where('name', 'like', '%'.trim($this->memberSearch).'%'))
                ->orderBy('name')
                ->limit(60)
                ->get();
        }

        return view('livewire.chat.sidebar', [
            'pollSeconds' => ChatSetting::pollSeconds('sidebar'),
            'recent' => $recent,
            'others' => $others,
            'groups' => $groups,
            'channels' => $channels,
            'candidates' => $candidates,
            'canCreate' => $me->canCreateGroups(),
            'canCreateChannel' => $me->canCreateChannels(),
        ]);
    }
}
