<?php

namespace App\Livewire\Admin;

use App\Models\Channel;
use App\Models\Conversation;
use App\Models\Group;
use Livewire\Component;
use Livewire\WithPagination;

/** Read-only overview of every private chat, group and channel. */
class Chats extends Component
{
    use WithPagination;

    public string $tab = 'direct';

    public string $search = '';

    public function paginationView(): string
    {
        return 'pagination.livewire';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['direct', 'groups', 'channels'], true) ? $tab : 'direct';
        $this->resetPage();
    }

    public function render()
    {
        abort_unless(auth()->user()->can('chats.view-any'), 403);
        $term = trim($this->search);

        $direct = $this->tab === 'direct'
            ? Conversation::query()->whereHas('messages')
                ->with(['userOne:id,name', 'userTwo:id,name', 'latestMessage.sender:id,name'])->withCount('messages')
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->whereHas('userOne', fn ($u) => $u->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('userTwo', fn ($u) => $u->where('name', 'like', "%{$term}%"))))
                ->orderByDesc('last_message_at')->paginate(15)
            : null;

        $groups = $this->tab === 'groups'
            ? Group::query()->with(['owner:id,name', 'latestMessage.sender:id,name'])->withCount('members', 'messages')
                ->when($term !== '', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                ->latest()->paginate(15)
            : null;

        $channels = $this->tab === 'channels'
            ? Channel::query()->with(['owner:id,name', 'latestMessage.sender:id,name'])->withCount('members', 'messages')
                ->when($term !== '', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                ->latest()->paginate(15)
            : null;

        return view('livewire.admin.chats', ['direct' => $direct, 'groups' => $groups, 'channels' => $channels])
            ->layout('layouts.chat', ['title' => 'همهٔ گفتگوها', 'back' => route('admin.dashboard')]);
    }
}
