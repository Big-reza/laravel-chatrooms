<?php

namespace App\Livewire\Concerns;

use App\Models\ChatRead;
use App\Models\ChatSetting;
use App\Support\ChatCache;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/**
 * Cheap polling for a message list.
 *
 * Every poll only runs one tiny COUNT/MAX query. The list is re-rendered (and its HTML sent
 * to the browser) only when something actually changed. The result of that query is cached
 * for one second, so everybody watching the same chat shares it.
 * Needs messageQuery() from DeletesMessages (already authorised).
 */
trait PollsMessages
{
    #[Locked]
    public string $lastSignature = '';

    /** Which part of the chat this list belongs to: private, group or channel. */
    abstract protected function pollScope(): string;

    /** Id of the conversation, group or channel this list shows. */
    abstract protected function pollTargetId(): int;

    /** Seconds between two polls, as the admin set it (0 = polling off). */
    public function pollSeconds(): int
    {
        return ChatSetting::pollSeconds($this->pollScope());
    }

    /** Called by wire:poll. */
    public function poll(): void
    {
        // The admin turned polling off while this page was open: render once so wire:poll drops out.
        if ($this->pollSeconds() === 0) {
            return;
        }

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
        $this->lastSignature = $this->signature(fresh: true);
    }

    /** Newest 100 messages, oldest first, with everything the bubbles need (no N+1). */
    protected function recentMessages(): Collection
    {
        $this->lastSignature = $this->signature(fresh: true);

        $messages = $this->messageQuery()
            ->with(['sender:id,name,image', 'replyTo:id,sender_id,body,attachment_mime', 'replyTo.sender:id,name'])
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        $this->markRead((int) $messages->max('id'));

        return $messages;
    }

    /** The user is looking at this list, so the red dot in the menu can go away. */
    private function markRead(int $newestId): void
    {
        if ($newestId <= 0) {
            return;
        }

        ChatRead::query()->updateOrCreate(
            ['user_id' => (int) auth()->id(), 'scope' => $this->pollScope(), 'target_id' => $this->pollTargetId()],
            ['last_read_id' => $newestId],
        );
    }

    /** One second of cache: a channel with ten readers runs this query once, not ten times. */
    private function signature(bool $fresh = false): string
    {
        $key = 'chat-signature-'.$this->pollScope().'-'.$this->pollTargetId();

        if ($fresh) {
            $signature = $this->freshSignature();
            ChatCache::put($key, $signature, 1);

            return $signature;
        }

        return ChatCache::remember($key, 1, fn (): string => $this->freshSignature());
    }

    private function freshSignature(): string
    {
        $row = $this->messageQuery()->toBase()->selectRaw('count(*) as total, max(id) as newest')->first();

        return ($row->total ?? 0).':'.($row->newest ?? 0);
    }
}
