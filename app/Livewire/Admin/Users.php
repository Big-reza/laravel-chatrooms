<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

/** Role assignment and account activation. */
class Users extends Component
{
    use WithPagination;

    public string $search = '';

    public function paginationView(): string
    {
        return 'pagination.livewire';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setRole(int $userId, string $role): void
    {
        $actor = auth()->user();
        $user = $this->editableUser($userId);
        abort_unless(Role::query()->where('name', $role)->where('guard_name', 'web')->exists(), 422);
        // Only the main admin can hand out the admin role.
        abort_if($role === 'admin' && ! $actor->hasRole('admin'), 403);
        abort_if($user->is($actor), 403, 'نقش خودت را از اینجا نمی‌توانی تغییر بدهی.');

        $user->syncRoles($role);
        $this->dispatch('toast', message: 'نقش کاربر تغییر کرد.');
    }

    public function toggleActive(int $userId): void
    {
        $user = $this->editableUser($userId);
        abort_if($user->is(auth()->user()), 403, 'حساب خودت را نمی‌توانی غیرفعال کنی.');

        $user->forceFill(['is_active' => ! $user->is_active])->save();
        $this->dispatch('toast', message: $user->is_active ? 'حساب فعال شد.' : 'حساب غیرفعال شد.');
    }

    /** Loads a user the current admin is allowed to change. */
    private function editableUser(int $userId): User
    {
        $actor = auth()->user();
        abort_unless($actor->can('users.manage'), 403);

        $user = User::query()->findOrFail($userId);
        // Delegated managers cannot touch main admins.
        abort_if($user->hasRole('admin') && ! $actor->hasRole('admin'), 403);

        return $user;
    }

    public function render()
    {
        $actor = auth()->user();
        abort_unless($actor->can('users.manage'), 403);

        $term = trim($this->search);

        return view('livewire.admin.users', [
            'users' => User::query()->with('roles')
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
                ->orderBy('name')->paginate(20),
            'roles' => Role::query()->where('guard_name', 'web')
                ->when(! $actor->hasRole('admin'), fn ($q) => $q->where('name', '!=', 'admin'))
                ->orderBy('name')->pluck('name'),
        ])->layout('layouts.chat', ['title' => 'مدیریت کاربران', 'back' => route('admin.dashboard')]);
    }
}
