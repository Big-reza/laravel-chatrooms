<?php

namespace App\Livewire\Admin;

use App\Models\ChatRestriction;
use App\Models\ChatSetting;
use App\Models\User;
use App\Support\ChatAccess as ChatAccessRules;
use Livewire\Component;
use Livewire\WithPagination;

/** Close messages for everybody or for one user, in one part of the chat or everywhere. */
class ChatAccess extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $chatOpen = true;

    public function mount(): void
    {
        $this->chatOpen = (bool) ChatSetting::current()->chat_open;
    }

    public function paginationView(): string
    {
        return 'pagination.livewire';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function toggleChatOpen(): void
    {
        $this->authorizeManage();

        $this->chatOpen = ! $this->chatOpen;
        ChatSetting::current()->update(['chat_open' => $this->chatOpen]);
        $this->dispatch('toast', message: $this->chatOpen ? 'چت برای همه باز شد.' : 'چت برای همه بسته شد.');
    }

    public function toggleRestriction(int $userId, string $scope): void
    {
        $this->authorizeManage();
        abort_unless(array_key_exists($scope, ChatAccessRules::SCOPES), 422);

        $user = User::query()->findOrFail($userId);
        abort_if($user->hasRole('admin'), 403);

        $restriction = ChatRestriction::query()->where('user_id', $user->id)->where('scope', $scope)->first();

        if ($restriction) {
            $restriction->delete();
            $this->dispatch('toast', message: 'محدودیت برداشته شد.');

            return;
        }

        ChatRestriction::query()->create([
            'user_id' => $user->id,
            'scope' => $scope,
            'created_by' => auth()->id(),
        ]);
        $this->dispatch('toast', message: 'محدودیت اعمال شد.');
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
    }

    public function render()
    {
        $this->authorizeManage();
        $term = trim($this->search);

        return view('livewire.admin.chat-access', [
            'users' => User::query()->with(['roles', 'restrictions'])
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
                ->orderBy('name')->paginate(20),
            'scopes' => ChatAccessRules::SCOPES,
        ])->layout('layouts.chat', ['title' => 'دسترسی گفتگو', 'back' => route('admin.dashboard')]);
    }
}
