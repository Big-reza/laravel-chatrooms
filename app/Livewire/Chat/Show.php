<?php

namespace App\Livewire\Chat;

use App\Livewire\Concerns\ComposesMessages;
use App\Models\Conversation;
use App\Models\User;
use App\Models\UserBlock;
use App\Support\ChatAccess;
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
        if ($this->isBlockedBetween()) {
            $this->addError('message', 'با توجه به بلاک بودن، ارسال پیام در این گفتگو ممکن نیست.');

            return;
        }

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

    /** Block the other person; until unblocked, neither side can send a private message. */
    public function blockUser(): void
    {
        abort_unless(ChatAccess::blockingEnabled(), 403);

        UserBlock::query()->firstOrCreate([
            'blocker_id' => auth()->id(),
            'blocked_id' => $this->recipientId,
        ]);

        $this->dispatch('toast', message: 'کاربر بلاک شد.');
    }

    /** Remove the block this user set on the other person. */
    public function unblockUser(): void
    {
        abort_unless(ChatAccess::blockingEnabled(), 403);

        UserBlock::query()
            ->where('blocker_id', auth()->id())
            ->where('blocked_id', $this->recipientId)
            ->delete();

        $this->dispatch('toast', message: 'بلاک برداشته شد.');
    }

    /** True while a block between the two accounts stops this chat (off means the feature is disabled). */
    private function isBlockedBetween(): bool
    {
        return ChatAccess::isBlockedBetween(auth()->user(), $this->recipientId);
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
        $blockFeatureEnabled = ChatAccess::blockingEnabled();
        $blockedBetween = $this->isBlockedBetween();
        $blockedByMe = $blockFeatureEnabled && auth()->user()->hasBlocked($this->recipientId);

        return view('livewire.chat.show', [
            'recipient' => $recipient,
            'canSend' => ! $blockedBetween && $this->canSendNow(),
            'blockFeatureEnabled' => $blockFeatureEnabled,
            'blockedBetween' => $blockedBetween,
            'blockedByMe' => $blockedByMe,
            'emojiCategories' => $this->emojiCategories(),
        ])->layout('layouts.chat', ['title' => $recipient->name]);
    }
}
