<?php

namespace App\Livewire\Concerns;

use App\Support\ChatAccess;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Shared composer state (text, attachment, emoji picker, reply) for direct, group and channel chats.
 * The using component must also `use WithFileUploads` and implement messageScope() and chatScope().
 */
trait ComposesMessages
{
    public $attachment = null;

    public string $message = '';

    /** Id of the message being answered (set from the browser when "reply" is pressed). */
    public ?int $replyingToId = null;

    public bool $emojiPickerOpen = false;

    public int $emojiCategory = 0;

    /** Messages of the conversation/group/channel this composer writes to (already authorised). */
    abstract protected function messageScope(): HasMany;

    /** Where this composer writes: private, group or channel (see ChatAccess::SCOPES). */
    abstract protected function chatScope(): string;

    /** The admin may close messages for this user or for everybody. */
    public function canSendNow(): bool
    {
        return ChatAccess::canSend(auth()->user(), $this->chatScope());
    }

    public function toggleEmojiPicker(): void
    {
        $this->emojiPickerOpen = ! $this->emojiPickerOpen;
    }

    public function selectEmojiCategory(int $index): void
    {
        if (array_key_exists($index, $this->emojiCategories())) {
            $this->emojiCategory = $index;
        }
    }

    public function addEmoji(string $emoji): void
    {
        foreach ($this->emojiCategories() as $category) {
            if (in_array($emoji, $category['items'], true)) {
                $this->message .= $emoji;

                return;
            }
        }
    }

    public function removeAttachment(): void
    {
        $this->reset('attachment');
    }

    public function cancelReply(): void
    {
        $this->reset('replyingToId');
    }

    protected function emojiCategories(): array
    {
        return require resource_path('data/chat-emojis.php');
    }

    /** The reply target, but only if it really belongs to this conversation/group. */
    private function validReplyId(): ?int
    {
        if ($this->replyingToId === null) {
            return null;
        }

        return $this->messageScope()->whereKey($this->replyingToId)->exists() ? $this->replyingToId : null;
    }

    /** Validates the composer and stores the file; returns message attributes or null on error. */
    protected function composePayload(): ?array
    {
        if (! $this->canSendNow()) {
            $this->addError('message', 'ارسال پیام در این بخش توسط مدیر بسته شده است.');

            return null;
        }

        $this->message = trim($this->message);

        if (filled($this->attachment) && ! auth()->user()->canSendMedia()) {
            $this->addError('attachment', 'ارسال عکس و ویدیو فعلاً غیرفعال است.');

            return null;
        }

        if ($this->message === '' && blank($this->attachment)) {
            $this->addError('message', 'متن یا فایل پیوست لازم است.');

            return null;
        }

        $data = $this->validate([
            'message' => ['nullable', 'string', 'max:10000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,mp4,webm,mov', 'max:51200'],
        ]);

        return [
            'sender_id' => auth()->id(),
            'body' => $data['message'] ?? '',
            'reply_to_id' => $this->validReplyId(),
            'attachment_path' => $this->attachment?->store('chat-media', 'local'),
            'attachment_name' => $this->attachment?->getClientOriginalName(),
            'attachment_mime' => $this->attachment?->getMimeType(),
            'attachment_size' => $this->attachment?->getSize(),
        ];
    }

    /** Clears the composer and tells the message list to refresh right away (no waiting for the poll). */
    protected function resetComposer(): void
    {
        $this->reset('message', 'attachment', 'emojiPickerOpen', 'replyingToId');
        $this->dispatch('message-sent');
    }
}
