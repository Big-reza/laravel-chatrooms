<?php

namespace App\Livewire\Groups;

use App\Livewire\Concerns\DeletesMessages;
use App\Livewire\Concerns\PollsMessages;
use App\Models\Group;
use App\Support\ChatPurge;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Polled message list of a group. */
class Messages extends Component
{
    use DeletesMessages, PollsMessages;

    #[Locked]
    public int $groupId;

    public function mount(int $groupId): void
    {
        $this->groupId = $groupId;
        $this->authorizeGroup();
    }

    public function render()
    {
        ChatPurge::runIfDue();

        return view('livewire.groups.messages', [
            'messages' => $this->recentMessages(),
            'pollSeconds' => $this->pollSeconds(),
        ]);
    }

    protected function pollScope(): string
    {
        return 'group';
    }

    protected function pollTargetId(): int
    {
        return $this->groupId;
    }

    private function authorizeGroup(): Group
    {
        $group = Group::query()->findOrFail($this->groupId);
        abort_unless($group->canView(auth()->user()), 404);

        return $group;
    }

    protected function messageQuery(): HasMany
    {
        return $this->authorizeGroup()->messages();
    }
}
