<?php

namespace App\Livewire\Admin;

use App\Support\Access;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Spatie\Permission\Models\Role;

/** Create roles and choose which permissions each role grants. */
class Roles extends Component
{
    public ?int $editingId = null;

    public bool $creating = false;

    public string $name = '';

    public array $selected = [];

    public function create(): void
    {
        $this->authorizeManage();
        $this->reset('editingId', 'name', 'selected');
        $this->resetValidation();
        $this->creating = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeManage();
        $role = Role::query()->with('permissions')->findOrFail($id);

        $this->creating = false;
        $this->editingId = (int) $role->id;
        $this->name = $role->name;
        $this->selected = $role->permissions->pluck('name')->all();
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'creating', 'name', 'selected');
    }

    public function save(): void
    {
        $this->authorizeManage();
        $role = $this->editingId ? Role::query()->findOrFail($this->editingId) : null;
        // The admin role always keeps every permission.
        abort_if($role?->name === 'admin', 403);

        if (! $role || ! Access::isBuiltIn($role->name)) {
            $this->validate([
                'name' => ['required', 'string', 'max:40', 'regex:/^[\pL\pN _-]+$/u',
                    Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role?->id)],
            ], [], ['name' => 'نام نقش']);
        }

        $role ??= new Role(['guard_name' => 'web']);
        if (! $role->exists || ! Access::isBuiltIn($role->name)) {
            $role->name = trim($this->name);
        }
        $role->save();
        Access::ensurePermissions();
        $role->syncPermissions(array_values(array_intersect($this->selected, Access::permissionNames())));

        $this->cancel();
        $this->dispatch('toast', message: 'نقش ذخیره شد.');
    }

    public function delete(int $id): void
    {
        $this->authorizeManage();
        $role = Role::query()->findOrFail($id);
        abort_if(Access::isBuiltIn($role->name), 403);

        $role->delete();
        if ($this->editingId === $id) {
            $this->cancel();
        }
        $this->dispatch('toast', message: 'نقش حذف شد.');
    }

    private function authorizeManage(): void
    {
        abort_unless(auth()->user()->can('roles.manage'), 403);
    }

    public function render()
    {
        $this->authorizeManage();

        return view('livewire.admin.roles', [
            'roles' => Role::query()->where('guard_name', 'web')->withCount('users', 'permissions')->orderBy('id')->get(),
            'groups' => Access::permissionGroups(),
            'editingRole' => $this->editingId ? Role::query()->find($this->editingId) : null,
        ])->layout('layouts.chat', ['title' => 'مدیریت نقش‌ها', 'back' => route('admin.dashboard')]);
    }
}
