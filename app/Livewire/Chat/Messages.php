<?php

namespace App\Livewire\Chat;

use App\Livewire\Concerns\DeletesMessages;
use App\Livewire\Concerns\PollsMessages;
use App\Models\Conversation;
use App\Support\ChatPurge;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Polled message list of a private conversation. */
class Messages extends Component
{
    use DeletesMessages, PollsMessages;

    #[Locked]
    public int $conversationId;

    public function mount(int $conversationId): void
    {
        $this->conversationId = $conversationId;
        $this->authorizeConversation();
    }

    public function render()
    {
        ChatPurge::runIfDue();

        return view('livewire.chat.messages', [
            'messages' => $this->recentMessages(),
            'pollSeconds' => $this->pollSeconds(),
        ]);
    }

    protected function pollScope(): string
    {
        return 'private';
    }

    protected function pollTargetId(): int
    {
        return $this->conversationId;
    }

    private function authorizeConversation(): Conversation
    {
        $conversation = Conversation::query()->findOrFail($this->conversationId);
        abort_unless($conversation->includes((int) auth()->id()), 404);

        return $conversation;
    }

    protected function messageQuery(): HasMany
    {
        return $this->authorizeConversation()->messages();
    }
}
