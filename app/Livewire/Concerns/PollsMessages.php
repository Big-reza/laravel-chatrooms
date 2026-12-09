<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/**
 * Cheap polling for a message list.
 *
 * Every poll only runs one tiny COUNT/MAX query. The list is re-rendered (and its HTML sent
 * to the browser) only when something actually changed, so polling can be fast (1s) without load.
 * Needs messageQuery() from DeletesMessages (already authorised).
 */
trait PollsMessages
{
    #[Locked]
    public string $lastSignature = '';

    /** Called by wire:poll. */
    public function poll(): void
    {
        $signature = $this->signature();

        if ($signature === $this->lastSignature) {
            $this->skipRender();

            return;
        }

        $this->lastSignature = $signature;
    }

    /** The composer just sent something: refresh immediately instead of waiting for the next poll. */
    #[On('message-sent')]
    public function refreshNow(): void
    {
        $this->lastSignature = $this->signature();
    }

    /** Newest 100 messages, oldest first, with everything the bubbles need (no N+1). */
    protected function recentMessages(): Collection
    {
        $this->lastSignature = $this->signature();

        return $this->messageQuery()
            ->with(['sender:id,name,image', 'replyTo:id,sender_id,body,attachment_mime', 'replyTo.sender:id,name'])
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();
    }

    private function signature(): string
    {
        $row = $this->messageQuery()->toBase()->selectRaw('count(*) as total, max(id) as newest')->first();

        return ($row->total ?? 0).':'.($row->newest ?? 0);
    }
}
