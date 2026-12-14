<?php

namespace App\Livewire\Channels;

use App\Livewire\Concerns\DeletesMessages;
use App\Livewire\Concerns\PollsMessages;
use App\Models\Channel;
use App\Support\ChatPurge;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Polled message list of a channel (signature-checked). */
class Messages extends Component
{
    use DeletesMessages, PollsMessages;

    #[Locked]
    public int $channelId;

    public function mount(int $channelId): void
    {
        $this->channelId = $channelId;
        $this->authorizeChannel();
    }

    public function render()
    {
        ChatPurge::runIfDue();

        return view('livewire.channels.messages', [
            'messages' => $this->recentMessages(),
            'pollSeconds' => $this->pollSeconds(),
        ]);
    }

    protected function pollScope(): string
    {
        return 'channel';
    }

    protected function pollTargetId(): int
    {
        return $this->channelId;
    }

    private function authorizeChannel(): Channel
    {
        $channel = Channel::query()->findOrFail($this->channelId);
        abort_unless($channel->canView(auth()->user()), 404);

        return $channel;
    }

    protected function messageQuery(): HasMany
    {
        return $this->authorizeChannel()->messages();
    }
}
