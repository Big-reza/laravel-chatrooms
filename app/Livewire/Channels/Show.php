<?php

namespace App\Livewire\Channels;

use App\Livewire\Concerns\ComposesMessages;
use App\Models\Channel;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Public channel: every account can read, members write, owner or managers edit. */
class Show extends Component
{
    use ComposesMessages, WithFileUploads;

    #[Locked]
    public int $channelId;

    public bool $showInfo = false;

    public string $newName = '';

    public string $newDescription = '';

    public ?int $inviteUserId = null;

    public $channelImage = null;

    public function mount(Channel $channel): void
    {
        $this->channelId = (int) $channel->id;
        $this->channel();
        $this->newName = $channel->name;
        $this->newDescription = (string) $channel->description;
    }

    public function toggleInfo(): void
    {
        $this->showInfo = ! $this->showInfo;
        $channel = $this->channel();
        $this->newName = $channel->name;
        $this->newDescription = (string) $channel->description;
        $this->resetValidation();
    }

    public function saveInfo(): void
    {
        $channel = $this->channel();
        abort_unless($channel->canManage(auth()->user()), 403);

        $data = $this->validate([
            'newName' => ['required', 'string', 'min:2', 'max:100'],
            'newDescription' => ['nullable', 'string', 'max:255'],
        ], [], ['newName' => 'نام کانال', 'newDescription' => 'توضیح کانال']);

        $channel->update([
            'name' => trim($data['newName']),
            'description' => filled($data['newDescription'] ?? null) ? trim($data['newDescription']) : null,
        ]);

        $this->dispatch('toast', message: 'اطلاعات کانال ذخیره شد.');
    }

    public function updatedChannelImage(): void
    {
        $channel = $this->channel();
        abort_unless($channel->canManage(auth()->user()), 403);

        $this->validate(['channelImage' => ['image', 'max:2048']], [], ['channelImage' => 'تصویر']);

        $old = $channel->image;
        $channel->update(['image' => Storage::disk('public')->putFile('avatars', $this->channelImage)]);
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        $this->reset('channelImage');
        $this->dispatch('toast', message: 'تصویر کانال تغییر کرد.');
    }

    public function removeChannelImage(): void
    {
        $channel = $this->channel();
        abort_unless($channel->canManage(auth()->user()), 403);

        if ($channel->image) {
            Storage::disk('public')->delete($channel->image);
            $channel->update(['image' => null]);
            $this->dispatch('toast', message: 'تصویر کانال حذف شد.');
        }
    }

    public function join(): void
    {
        $this->channel()->members()->syncWithoutDetaching([auth()->id()]);
        $this->dispatch('toast', message: 'عضو کانال شدی.');
    }

    public function leave(): void
    {
        $channel = $this->channel();

        if ($channel->isOwner(auth()->user())) {
            $this->dispatch('toast', message: 'سازندهٔ کانال نمی‌تواند خارج شود؛ کانال را حذف کن.');

            return;
        }

        $channel->members()->detach(auth()->id());
        $this->dispatch('toast', message: 'از کانال خارج شدی.');
    }

    public function addMember(): void
    {
        $channel = $this->channel();
        abort_unless($channel->canManage(auth()->user()), 403);

        $data = $this->validate([
            'inviteUserId' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
        ], [], ['inviteUserId' => 'کاربر']);

        $channel->members()->syncWithoutDetaching([$data['inviteUserId']]);
        $this->reset('inviteUserId');
        $this->dispatch('toast', message: 'عضو جدید اضافه شد.');
    }

    /** Main-admin only: adds every active user who is not a member yet; current members stay as they are. */
    public function addAllMembers(): void
    {
        $channel = $this->channel();
        abort_unless(auth()->user()->hasRole('admin'), 403);

        $ids = User::query()
            ->where('is_active', true)
            ->whereNotIn('id', $channel->members()->select('users.id'))
            ->pluck('id');

        if ($ids->isEmpty()) {
            $this->dispatch('toast', message: 'همهٔ کاربران از قبل عضو هستند.');

            return;
        }

        $channel->members()->syncWithoutDetaching($ids->all());
        $this->dispatch('toast', message: 'بقیهٔ کاربران به کانال اضافه شدند.');
    }

    public function removeMember(int $userId): void
    {
        $channel = $this->channel();
        abort_unless($channel->canManage(auth()->user()), 403);

        if ((int) $channel->created_by === $userId) {
            $this->dispatch('toast', message: 'سازندهٔ کانال را نمی‌توان حذف کرد.');

            return;
        }

        $channel->members()->detach($userId);
        $this->dispatch('toast', message: 'عضو از کانال حذف شد.');
    }

    public function deleteChannel(): void
    {
        $channel = $this->channel();
        abort_unless($channel->canDelete(auth()->user()), 403);

        $paths = $channel->messages()->whereNotNull('attachment_path')->pluck('attachment_path')->all();
        $image = $channel->image;
        $channel->delete();
        Storage::disk('local')->delete($paths);
        if ($image) {
            Storage::disk('public')->delete($image);
        }

        $this->redirectRoute('home', ['tab' => 'channels']);
    }

    public function sendMessage(): void
    {
        $channel = $this->channel();
        abort_unless($channel->isMember(auth()->user()), 403);

        $payload = $this->composePayload();
        if ($payload === null) {
            return;
        }

        $channel->messages()->create($payload);
        $this->resetComposer();
    }

    protected function messageScope(): HasMany
    {
        return $this->channel()->messages();
    }

    protected function chatScope(): string
    {
        return 'channel';
    }

    private function channel(): Channel
    {
        $channel = Channel::query()->findOrFail($this->channelId);
        abort_unless($channel->canView(auth()->user()), 404);

        return $channel;
    }

    public function render()
    {
        $channel = $this->channel();
        $user = auth()->user();
        $isMember = $channel->isMember($user);
        $canManage = $channel->canManage($user);

        return view('livewire.channels.show', [
            'channel' => $channel,
            'members' => $channel->members()->orderBy('name')->get(),
            'invitable' => $this->showInfo && $canManage
                ? User::query()->where('is_active', true)->whereNotIn('id', $channel->members()->select('users.id'))->orderBy('name')->get(['id', 'name'])
                : collect(),
            'isMember' => $isMember,
            'canManage' => $canManage,
            'canSend' => $isMember && $this->canSendNow(),
            'emojiCategories' => $this->emojiCategories(),
        ])->layout('layouts.chat', ['title' => $channel->name, 'back' => route('home', ['tab' => 'channels'])]);
    }
}
