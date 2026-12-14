<?php

use App\Livewire\Channels\Messages;
use App\Livewire\Channels\Show;
use App\Livewire\Chat\Sidebar;
use App\Models\Channel;
use App\Models\ChatRestriction;
use App\Models\ChatSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    ChatSetting::forget();
});

test('a user can create a channel, write in it and see the message', function () {
    ChatSetting::current()->update(['channel_creation_enabled' => true]);
    $creator = User::factory()->create();
    $this->actingAs($creator);

    Livewire::test(Sidebar::class)
        ->call('startCreateChannel')
        ->set('channelName', 'اخبار')
        ->set('channelDescription', 'خبرهای مهم')
        ->call('createChannel');

    $channel = Channel::query()->firstOrFail();
    expect($channel->name)->toBe('اخبار');
    expect($channel->isMember($creator))->toBeTrue();

    Livewire::test(Show::class, ['channel' => $channel])
        ->set('message', 'سلام کانال')
        ->call('sendMessage')
        ->assertHasNoErrors();

    expect($channel->messages()->count())->toBe(1);

    Livewire::test(Messages::class, ['channelId' => $channel->id])
        ->assertSee('سلام کانال')
        ->assertSee('wire:poll.3s', false);
});

test('a normal user cannot create a channel while the admin has not allowed it', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Sidebar::class)->call('startCreateChannel')->assertStatus(403);

    expect(Channel::query()->count())->toBe(0);
});

test('every user can read a channel but only members can write', function () {
    $creator = User::factory()->create();
    $reader = User::factory()->create();
    $channel = Channel::query()->create(['created_by' => $creator->id, 'name' => 'عمومی']);
    $channel->members()->sync([$creator->id]);

    $this->actingAs($reader)->get(route('channels.show', $channel))
        ->assertOk()
        ->assertSee('عمومی')
        ->assertSee('برای نوشتن، عضو کانال شو');

    Livewire::test(Show::class, ['channel' => $channel])
        ->set('message', 'سلام')
        ->call('sendMessage')
        ->assertStatus(403);
});

test('a channel restriction stops a member from sending', function () {
    $member = User::factory()->create();
    $channel = Channel::query()->create(['created_by' => $member->id, 'name' => 'ساکت']);
    $channel->members()->sync([$member->id]);
    ChatRestriction::query()->create(['user_id' => $member->id, 'scope' => 'channel']);

    $this->actingAs($member);

    Livewire::test(Show::class, ['channel' => $channel])
        ->set('message', 'سلام')
        ->call('sendMessage')
        ->assertHasErrors('message');

    expect($channel->messages()->count())->toBe(0);
});
