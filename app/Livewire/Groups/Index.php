<?php

namespace App\Livewire\Groups;

use App\Models\ChatSetting;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Index extends Component
{
    public string $name = '';

    public array $members = [];

    public function createGroup(): void
    {
        $creator = auth()->user();
        abort_unless(ChatSetting::current()->group_creation_enabled || $creator->hasAnyRole(['admin', 'group-creator', 'group-manager']), 403);
        $data = $this->validate(['name' => ['required', 'string', 'min:2', 'max:100'], 'members' => ['array'], 'members.*' => ['integer', 'exists:users,id']]);
        $group = DB::transaction(function () use ($creator, $data): Group {
            $group = Group::query()->create(['created_by' => $creator->id, 'name' => $data['name']]);
            $group->members()->sync(array_unique([(int) $creator->id, ...array_map('intval', $data['members'])]));

            return $group;
        });
        $this->redirectRoute('groups.show', $group->id);
    }

    public function render()
    {
        return view('livewire.groups.index', [
            'groups' => auth()->user()->groups()->withCount('members')->latest('groups.created_at')->get(),
            'users' => User::query()->whereKeyNot(auth()->id())->orderBy('name')->get(['id', 'name']),
            'canCreate' => ChatSetting::current()->group_creation_enabled || auth()->user()->hasAnyRole(['admin', 'group-creator', 'group-manager']),
        ])->layout('layouts.chat', ['title' => 'گروه‌های من']);
    }
}
