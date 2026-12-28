<?php

namespace App\Livewire\Admin;

use App\Models\ChatSetting;
use App\Models\Conversation;
use App\Models\Group;
use App\Models\GroupMessage;
use App\Models\Message;
use App\Models\User;
use App\Support\ChatPurge;
use App\Support\ChatTime;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Overview numbers and the global feature switches. */
class Dashboard extends Component
{
    private const SWITCHES = ['login_enabled', 'registration_enabled', 'group_creation_enabled', 'channel_creation_enabled', 'media_enabled'];

    public bool $purgeEnabled = false;

    public string $purgeAt = '';

    public string $purgeEvery = '0';

    public bool $purgeShow = true;

    /** scope => seconds between two polls, as the admin set it */
    public array $pollSeconds = [];

    public function mount(): void
    {
        $settings = ChatSetting::current();
        foreach (array_keys(ChatSetting::POLL_COLUMNS) as $scope) {
            $this->pollSeconds[$scope] = ChatSetting::pollSeconds($scope);
        }
        $this->purgeEnabled = (bool) $settings->purge_enabled;
        $this->purgeAt = ChatTime::inputValue($settings->purge_at);
        $this->purgeEvery = (string) (int) $settings->purge_every_hours;
        $this->purgeShow = (bool) $settings->purge_show_countdown;
    }

    public function savePurge(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);

        $this->validate([
            'purgeAt' => [Rule::requiredIf($this->purgeEnabled), 'nullable', 'date'],
            'purgeEvery' => ['required', 'integer', 'min:0', 'max:8760'],
        ], [], ['purgeAt' => 'زمان پاک‌سازی', 'purgeEvery' => 'تکرار']);

        // The admin types the deadline as Iran time; it is stored in UTC like every other timestamp.
        $at = ChatTime::parseInput($this->purgeAt);
        if ($this->purgeEnabled && $at->isPast()) {
            $this->addError('purgeAt', 'زمان پاک‌سازی باید در آینده باشد.');

            return;
        }

        ChatSetting::current()->update([
            'purge_enabled' => $this->purgeEnabled,
            'purge_at' => $at,
            'purge_every_hours' => (int) $this->purgeEvery,
            'purge_show_countdown' => $this->purgeShow,
        ]);

        $this->dispatch('toast', message: 'تنظیمات پاک‌سازی ذخیره شد.');
    }

    /** How often each part of the chat asks the server for new messages. */
    public function savePolling(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);

        $this->validate([
            'pollSeconds.*' => ['required', 'integer', 'min:'.ChatSetting::POLL_MIN, 'max:'.ChatSetting::POLL_MAX],
        ], [], [
            'pollSeconds.private' => 'فاصلهٔ گفتگوی خصوصی',
            'pollSeconds.group' => 'فاصلهٔ گروه‌ها',
            'pollSeconds.channel' => 'فاصلهٔ کانال‌ها',
            'pollSeconds.sidebar' => 'فاصلهٔ منوها (فهرست کنار صفحه)',
        ]);

        $columns = [];
        foreach (ChatSetting::POLL_COLUMNS as $scope => $column) {
            $columns[$column] = (int) $this->pollSeconds[$scope];
        }

        ChatSetting::current()->update($columns);

        $this->dispatch('toast', message: 'سرعت بروزرسانی چت ذخیره شد.');
    }

    public function purgeNow(): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);

        ChatPurge::purgeAll();
        $this->dispatch('toast', message: 'همهٔ پیام‌ها پاک شد.');
    }

    public function toggle(string $key): void
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);
        abort_unless(in_array($key, self::SWITCHES, true), 422);

        $settings = ChatSetting::current();
        $settings->update([$key => ! $settings->{$key}]);
    }

    public function render()
    {
        abort_unless(auth()->user()->can('admin.access'), 403);

        return view('livewire.admin.dashboard', [
            'settings' => ChatSetting::current(),
            'stats' => [
                'کاربر' => User::query()->count(),
                'کاربر غیرفعال' => User::query()->where('is_active', false)->count(),
                'گفتگوی خصوصی' => Conversation::query()->count(),
                'گروه' => Group::query()->count(),
                'پیام' => Message::query()->count() + GroupMessage::query()->count(),
            ],
        ])->layout('layouts.chat', ['title' => 'پنل مدیریت', 'back' => route('home')]);
    }
}
