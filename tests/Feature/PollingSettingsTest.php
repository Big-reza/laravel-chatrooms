<?php

use App\Livewire\Admin\Dashboard;
use App\Livewire\Channels\Messages as ChannelMessages;
use App\Models\Channel;
use App\Models\ChatSetting;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    ChatSetting::forget();
});

test('the admin sets a different polling interval for each part of the chat', function () {
    $admin = User::factory()->create();
    Access::makeAdmin($admin);
    $this->actingAs($admin);

    Livewire::test(Dashboard::class)
        ->set('pollSeconds.private', 4)
        ->set('pollSeconds.group', 5)
        ->set('pollSeconds.channel', 6)
        ->set('pollSeconds.sidebar', 20)
        ->call('savePolling')
        ->assertHasNoErrors();

    expect(ChatSetting::current()->poll_channel)->toBe(6);
    expect(ChatSetting::pollSeconds('channel'))->toBe(6);
    expect(ChatSetting::pollSeconds('sidebar'))->toBe(20);

    $channel = Channel::query()->create(['created_by' => $admin->id, 'name' => 'خبر']);
    $channel->members()->sync([$admin->id]);

    Livewire::test(ChannelMessages::class, ['channelId' => $channel->id])
        ->assertSee('wire:poll.6s', false);
});

test('a polling interval outside the allowed range is rejected', function () {
    $admin = User::factory()->create();
    Access::makeAdmin($admin);
    $this->actingAs($admin);

    Livewire::test(Dashboard::class)
        ->set('pollSeconds.channel', ChatSetting::POLL_MAX + 1)
        ->call('savePolling')
        ->assertHasErrors('pollSeconds.channel');

    expect(ChatSetting::pollSeconds('channel'))->toBe(ChatSetting::POLL_DEFAULTS['channel']);
});

test('zero turns the automatic refresh of that part off', function () {
    $admin = User::factory()->create();
    Access::makeAdmin($admin);
    $this->actingAs($admin);

    Livewire::test(Dashboard::class)
        ->set('pollSeconds.channel', 0)
        ->call('savePolling')
        ->assertHasNoErrors();

    $channel = Channel::query()->create(['created_by' => $admin->id, 'name' => 'بی‌صدا']);
    $channel->members()->sync([$admin->id]);

    Livewire::test(ChannelMessages::class, ['channelId' => $channel->id])
        ->assertDontSee('wire:poll', false);
});

test('turning polling off stops an already open list on its next poll', function () {
    $admin = User::factory()->create();
    Access::makeAdmin($admin);
    $this->actingAs($admin);

    $channel = Channel::query()->create(['created_by' => $admin->id, 'name' => 'خبر']);
    $channel->members()->sync([$admin->id]);

    $component = Livewire::test(ChannelMessages::class, ['channelId' => $channel->id])
        ->assertSee('wire:poll.3s', false);

    ChatSetting::current()->update(['poll_channel' => 0]);

    $component->call('poll')->assertDontSee('wire:poll', false);
});

test('a user without the settings permission cannot change the polling interval', function () {
    Access::syncDefaults();
    $moderator = User::factory()->create();
    $moderator->assignRole('moderator');
    $this->actingAs($moderator);

    Livewire::test(Dashboard::class)
        ->set('pollSeconds.channel', 30)
        ->call('savePolling')
        ->assertStatus(403);

    expect(ChatSetting::pollSeconds('channel'))->toBe(ChatSetting::POLL_DEFAULTS['channel']);
});
