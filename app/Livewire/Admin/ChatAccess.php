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

    /** scope => is sending open for everybody in that part? */
    public array $open = [];

    /** Is the block feature available to everybody? */
    public bool $blockEnabled = true;

    public function mount(): void
    {
        $settings = ChatSetting::current();

        foreach (ChatSetting::OPEN_COLUMNS as $scope => $column) {
            $this->open[$scope] = $settings->openFor($scope);
        }

        $this->blockEnabled = (bool) $settings->block_enabled;
    }

    public function paginationView(): string
    {
        return 'pagination.livewire';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /** Close or open one part of the chat for everybody. */
    public function toggleScope(string $scope): void
    {
        $this->authorizeManage();
        abort_unless(isset(ChatSetting::OPEN_COLUMNS[$scope]), 422);

        $settings = ChatSetting::current();
        $column = ChatSetting::OPEN_COLUMNS[$scope];
        $value = ! $settings->{$column};
        $settings->update([$column => $value]);

        foreach (ChatSetting::OPEN_COLUMNS as $name => $col) {
            $this->open[$name] = $settings->openFor($name);
        }

        $label = ChatAccessRules::SCOPES[$scope];

        $this->dispatch('toast', message: $value
            ? "ارسال پیام در «{$label}» برای همه باز شد."
            : "ارسال پیام در «{$label}» برای همه بسته شد.");
    }

    /** Turn the block feature on or off for everybody. */
    public function toggleBlocking(): void
    {
        $this->authorizeManage();

        $settings = ChatSetting::current();
        $settings->update(['block_enabled' => ! $settings->block_enabled]);
        $this->blockEnabled = (bool) $settings->block_enabled;

        $this->dispatch('toast', message: $this->blockEnabled
            ? 'امکان بلاک کردن کاربران فعال شد.'
            : 'امکان بلاک کردن کاربران غیرفعال شد.');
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
