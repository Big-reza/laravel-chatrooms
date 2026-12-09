<?php

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/** Delete one message of the list this component shows, if the role allows it. */
trait DeletesMessages
{
    /** Messages of the conversation/group this component belongs to (already authorised). */
    abstract protected function messageQuery(): HasMany;

    public function deleteMessage(int $id): void
    {
        $message = $this->messageQuery()->whereKey($id)->first();
        if (! $message) {
            return;
        }

        abort_unless(auth()->user()->canDeleteMessage((int) $message->sender_id), 403);

        if ($message->attachment_path) {
            Storage::disk('local')->delete($message->attachment_path);
        }
        $message->delete();
    }
}
