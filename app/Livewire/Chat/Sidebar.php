<?php

namespace App\Livewire\Chat;

use App\Models\Conversation;
use App\Models\Group;
use App\Models\GroupMessage;
use App\Models\Message;
use App\Models\User;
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

    public string $groupName = '';

    public array $groupMembers = [];

    public string $memberSearch = '';

    public function mount(string $activeType = '', int $activeId = 0): void
    {
        $this->activeType = $activeType;
        $this->activeId = $activeId;
        $this->tab = $activeType === 'group' || ($activeType === '' && request()->query('tab') === 'groups') ? 'groups' : 'chats';
    }

    public function startCreate(): void
    {
        abort_unless(auth()->user()->canCreateGroups(), 403);
        $this->reset('groupName', 'groupMembers', 'memberSearch');
        $this->resetValidation();
        $this->tab = 'groups';
        $this->creating = true;
    }

    public function cancelCreate(): void
    {
        $this->creating = false;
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

    /** Called by wire:poll. Re-renders only when a chat, group or user actually changed. */
    public function poll(): void
    {
        \App\Support\ChatPurge::runIfDue(); // the timed purge must still fire for people sitting on the menu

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
        $users = User::query()->where('is_active', true)->toBase()
            ->selectRaw('count(*) as c, max(updated_at) as m')->first();

        return md5(json_encode([$conversations, $messages, $groups, $groupMessages, $members, $users]));
    }

    /** Short timestamp: time for today, date otherwise. */
    public function stamp(?CarbonInterface $at): string
    {
        if (! $at) {
            return '';
        }

        return $at->isToday() ? $at->format('H:i') : $at->format('Y/m/d');
    }

    private function preview(?object $message, bool $withSender = false): string
    {
        if (! $message) {
            return '';
        }

        $text = filled($message->body) ? Str::limit(str_replace("\n", ' ', $message->body), 60) : '📎 پیوست';

        return $withSender && $message->sender ? $message->sender->name.': '.$text : $text;
    }

    public function render()
    {
        \App\Support\ChatPurge::runIfDue();
        $this->lastSignature = $this->signature();

        $me = auth()->user();
        $myId = (int) $me->id;
        $term = trim($this->search);
        $matches = fn (string $name): bool => $term === '' || mb_stripos($name, $term) !== false;

        $recent = collect();
        $others = collect();
        $groups = collect();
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
        } else {
            $groups = $me->groups()
                ->with('latestMessage.sender:id,name')
                ->withCount('members')
                ->get()
                ->filter(fn (Group $g) => $matches($g->name))
                ->sortByDesc(fn (Group $g) => ($g->latestMessage?->created_at ?? $g->created_at)->getTimestamp())
                ->values();
        }

        if ($this->creating) {
            $candidates = User::query()
                ->whereKeyNot($myId)
                ->where('is_active', true)
                ->when(trim($this->memberSearch) !== '', fn ($q) => $q->where('name', 'like', '%'.trim($this->memberSearch).'%'))
                ->orderBy('name')
                ->limit(60)
                ->get();
        }

        return view('livewire.chat.sidebar', [
            'recent' => $recent,
            'others' => $others,
            'groups' => $groups,
            'candidates' => $candidates,
            'canCreate' => $me->canCreateGroups(),
        ]);
    }
}
