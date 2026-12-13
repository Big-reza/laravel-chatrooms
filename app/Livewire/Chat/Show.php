<?php

namespace App\Livewire\Chat;

use App\Livewire\Concerns\ComposesMessages;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** One private conversation. */
class Show extends Component
{
    use ComposesMessages, WithFileUploads;

    #[Locked]
    public int $recipientId;

    #[Locked]
    public int $conversationId;

    public function mount(string $uuid): void
    {
        $recipient = User::query()->where('uuid', $uuid)->firstOrFail();
        abort_if((int) $recipient->id === (int) auth()->id(), 404);

        $this->recipientId = (int) $recipient->id;
        $this->conversationId = (int) Conversation::forUsers((int) auth()->id(), $this->recipientId)->id;
    }

    public function sendMessage(): void
    {
        $payload = $this->composePayload();
        if ($payload === null) {
            return;
        }

        // One insert + one update: no transaction/row lock needed for a plain append.
        $conversation = $this->conversation();
        $conversation->messages()->create($payload);
        Conversation::query()->whereKey($conversation->id)->update(['last_message_at' => now()]);

        $this->resetComposer();
    }

    protected function messageScope(): HasMany
    {
        return $this->conversation()->messages();
    }

    protected function chatScope(): string
    {
        return 'private';
    }

    private function conversation(): Conversation
    {
        $conversation = Conversation::query()->findOrFail($this->conversationId);
        abort_unless($conversation->includes((int) auth()->id()) && $conversation->includes($this->recipientId), 404);

        return $conversation;
    }

    public function render()
    {
        $this->conversation();
        $recipient = User::query()->findOrFail($this->recipientId);

        return view('livewire.chat.show', [
            'recipient' => $recipient,
            'canSend' => $this->canSendNow(),
            'emojiCategories' => $this->emojiPickerOpen ? $this->emojiCategories() : [],
        ])->layout('layouts.chat', ['title' => $recipient->name]);
    }
}
