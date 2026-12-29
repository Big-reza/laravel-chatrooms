<?php

namespace App\Livewire\Groups;

use App\Livewire\Concerns\ComposesMessages;
use App\Models\Group;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Group conversation plus the info drawer (rename, members, leave, delete). */
class Show extends Component
{
    use ComposesMessages, WithFileUploads;

    #[Locked]
    public int $groupId;

    public bool $showInfo = false;

    public string $newName = '';

    public ?int $inviteUserId = null;

    public $groupImage = null;

    public function mount(Group $group): void
    {
        $this->groupId = (int) $group->id;
        $this->group();
        $this->newName = $group->name;
    }

    public function toggleInfo(): void
    {
        $this->showInfo = ! $this->showInfo;
        $this->newName = $this->group()->name;
        $this->resetValidation();
    }

    public function rename(): void
    {
        $group = $this->group();
        abort_unless($group->canRename(auth()->user()), 403);

        $data = $this->validate(['newName' => ['required', 'string', 'min:2', 'max:100']], [], ['newName' => 'نام گروه']);
        $group->update(['name' => trim($data['newName'])]);
        $this->dispatch('toast', message: 'نام گروه تغییر کرد.');
    }

    /** Saves the picked picture as soon as it finishes uploading (owner / anyone who may rename). */
    public function updatedGroupImage(): void
    {
        $group = $this->group();
        abort_unless($group->canRename(auth()->user()), 403);

        $this->validate(['groupImage' => ['image', 'max:2048']], [], ['groupImage' => 'تصویر']);

        $old = $group->image;
        $group->update(['image' => Storage::disk('public')->putFile('avatars', $this->groupImage)]);
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        $this->reset('groupImage');
        $this->dispatch('toast', message: 'تصویر گروه تغییر کرد.');
    }

    public function removeGroupImage(): void
    {
        $group = $this->group();
        abort_unless($group->canRename(auth()->user()), 403);

        if ($group->image) {
            Storage::disk('public')->delete($group->image);
            $group->update(['image' => null]);
            $this->dispatch('toast', message: 'تصویر گروه حذف شد.');
        }
    }

    public function addMember(): void
    {
        $group = $this->group();
        abort_unless($group->canManageMembers(auth()->user()), 403);

        $data = $this->validate([
            'inviteUserId' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
        ], [], ['inviteUserId' => 'کاربر']);

        $group->members()->syncWithoutDetaching([$data['inviteUserId']]);
        $this->reset('inviteUserId');
        $this->dispatch('toast', message: 'عضو جدید اضافه شد.');
    }

    /** Main-admin only: adds every active user who is not a member yet; current members stay as they are. */
    public function addAllMembers(): void
    {
        $group = $this->group();
        abort_unless(auth()->user()->hasRole('admin'), 403);

        $ids = User::query()
            ->where('is_active', true)
            ->whereNotIn('id', $group->members()->select('users.id'))
            ->pluck('id');

        if ($ids->isEmpty()) {
            $this->dispatch('toast', message: 'همهٔ کاربران از قبل عضو هستند.');

            return;
        }

        $group->members()->syncWithoutDetaching($ids->all());
        $this->dispatch('toast', message: 'بقیهٔ کاربران به گروه اضافه شدند.');
    }

    public function removeMember(int $userId): void
    {
        $group = $this->group();
        abort_unless($group->canManageMembers(auth()->user()), 403);

        if ((int) $group->created_by === $userId) {
            $this->dispatch('toast', message: 'سازندهٔ گروه را نمی‌توان حذف کرد.');

            return;
        }

        $group->members()->detach($userId);
        $this->dispatch('toast', message: 'عضو از گروه حذف شد.');
    }

    public function joinGroup(): void
    {
        $group = $this->group();
        abort_unless($group->canManageMembers(auth()->user()), 403);
        $group->members()->syncWithoutDetaching([auth()->id()]);
    }

    public function leave(): void
    {
        $group = $this->group();
        $user = auth()->user();

        if ($group->isOwner($user)) {
            $this->dispatch('toast', message: 'سازنده نمی‌تواند گروه را ترک کند؛ گروه را حذف کن.');

            return;
        }

        $group->members()->detach($user->id);
        $this->redirectRoute('home', ['tab' => 'groups']);
    }

    public function deleteGroup(): void
    {
        $group = $this->group();
        abort_unless($group->canDelete(auth()->user()), 403);

        $paths = $group->messages()->whereNotNull('attachment_path')->pluck('attachment_path')->all();
        $image = $group->image;
        $group->delete();
        Storage::disk('local')->delete($paths);
        if ($image) {
            Storage::disk('public')->delete($image);
        }

        $this->redirectRoute('home', ['tab' => 'groups']);
    }

    public function sendMessage(): void
    {
        $group = $this->group();
        abort_unless($group->isMember(auth()->user()), 403);

        $payload = $this->composePayload();
        if ($payload === null) {
            return;
        }

        $group->messages()->create($payload);
        $this->resetComposer();
    }

    protected function messageScope(): HasMany
    {
        return $this->group()->messages();
    }

    protected function chatScope(): string
    {
        return 'group';
    }

    private function group(): Group
    {
        $group = Group::query()->findOrFail($this->groupId);
        abort_unless($group->canView(auth()->user()), 404);

        return $group;
    }

    public function render()
    {
        $group = $this->group();
        $user = auth()->user();
        $isMember = $group->isMember($user);

        return view('livewire.groups.show', [
            'group' => $group,
            'members' => $group->members()->orderBy('name')->get(),
            'invitable' => $this->showInfo && $group->canManageMembers($user)
                ? User::query()->where('is_active', true)->whereNotIn('id', $group->members()->select('users.id'))->orderBy('name')->get(['id', 'name'])
                : collect(),
            'isMember' => $isMember,
            'canRename' => $group->canRename($user),
            'canManageMembers' => $group->canManageMembers($user),
            'canDelete' => $group->canDelete($user),
            'canLeave' => $isMember && ! $group->isOwner($user),
            'canSend' => $this->canSendNow(),
            'emojiCategories' => $this->emojiCategories(),
        ])->layout('layouts.chat', ['title' => $group->name, 'back' => route('home', ['tab' => 'groups'])]);
    }
}
