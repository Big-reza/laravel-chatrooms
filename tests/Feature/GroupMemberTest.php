<?php

use App\Livewire\Channels\Show as ChannelShow;
use App\Livewire\Chat\Sidebar;
use App\Livewire\Groups\Show as GroupShow;
use App\Models\Channel;
use App\Models\ChatSetting;
use App\Models\Group;
use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    ChatSetting::forget();
});

test('main admin can add every active user who is not a group member yet', function () {
    $admin = User::factory()->create();
    Access::makeAdmin($admin);
    $member = User::factory()->create();
    $newcomer = User::factory()->create();
    $inactive = User::factory()->create(['is_active' => false]);
    $group = Group::query()->create(['created_by' => $admin->id, 'name' => 'تیم']);
    $group->members()->sync([$admin->id, $member->id]);

    $this->actingAs($admin);

    Livewire::test(GroupShow::class, ['group' => $group])
        ->call('toggleInfo')
        ->call('addAllMembers')
        ->assertHasNoErrors();

    $memberIds = $group->members()->pluck('users.id')->all();
    expect($memberIds)->toContain($admin->id, $member->id, $newcomer->id);
    expect($memberIds)->not->toContain($inactive->id);
});

test('a group manager who is not the main admin cannot add everyone', function () {
    $owner = User::factory()->create();
    Access::syncDefaults();
    $owner->assignRole('group-manager');
    $other = User::factory()->create();
    $group = Group::query()->create(['created_by' => $owner->id, 'name' => 'تیم']);
    $group->members()->sync([$owner->id]);

    $this->actingAs($owner);

    Livewire::test(GroupShow::class, ['group' => $group])
        ->call('addAllMembers')
        ->assertStatus(403);

    expect($group->members()->pluck('users.id')->all())->not->toContain($other->id);
});

test('a normal group member cannot add everyone', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $other = User::factory()->create();
    $group = Group::query()->create(['created_by' => $owner->id, 'name' => 'تیم']);
    $group->members()->sync([$owner->id, $member->id]);

    $this->actingAs($member);

    Livewire::test(GroupShow::class, ['group' => $group])
        ->call('addAllMembers')
        ->assertStatus(403);

    expect($group->members()->pluck('users.id')->all())->not->toContain($other->id);
});

test('main admin can add every active user who is not a channel member yet', function () {
    $admin = User::factory()->create();
    Access::makeAdmin($admin);
    $member = User::factory()->create();
    $newcomer = User::factory()->create();
    $inactive = User::factory()->create(['is_active' => false]);
    $channel = Channel::query()->create(['created_by' => $admin->id, 'name' => 'اخبار']);
    $channel->members()->sync([$admin->id, $member->id]);

    $this->actingAs($admin);

    Livewire::test(ChannelShow::class, ['channel' => $channel])
        ->call('toggleInfo')
        ->call('addAllMembers')
        ->assertHasNoErrors();

    $memberIds = $channel->members()->pluck('users.id')->all();
    expect($memberIds)->toContain($admin->id, $member->id, $newcomer->id);
    expect($memberIds)->not->toContain($inactive->id);
});

test('a channel manager who is not the main admin cannot add everyone', function () {
    $owner = User::factory()->create();
    Access::syncDefaults();
    $owner->assignRole('group-manager');
    $other = User::factory()->create();
    $channel = Channel::query()->create(['created_by' => $owner->id, 'name' => 'اخبار']);
    $channel->members()->sync([$owner->id]);

    $this->actingAs($owner);

    Livewire::test(ChannelShow::class, ['channel' => $channel])
        ->call('addAllMembers')
        ->assertStatus(403);

    expect($channel->members()->pluck('users.id')->all())->not->toContain($other->id);
});

test('main admin can select all members while creating a group and a channel', function () {
    $admin = User::factory()->create();
    Access::makeAdmin($admin);
    $other = User::factory()->create();
    $inactive = User::factory()->create(['is_active' => false]);
    ChatSetting::current()->update(['group_creation_enabled' => true, 'channel_creation_enabled' => true]);

    $this->actingAs($admin);

    Livewire::test(Sidebar::class)
        ->call('startCreate')
        ->assertSee('افزودن همه')
        ->call('selectAllGroupMembers')
        ->assertSet('groupMembers', [$other->id])
        ->set('groupName', 'همه')
        ->call('createGroup');

    $group = Group::query()->firstOrFail();
    expect($group->members()->pluck('users.id')->all())->toContain($admin->id, $other->id);
    expect($group->members()->pluck('users.id')->all())->not->toContain($inactive->id);

    Livewire::test(Sidebar::class)
        ->call('startCreateChannel')
        ->assertSee('افزودن همه')
        ->call('selectAllChannelMembers')
        ->assertSet('channelMembers', [$other->id])
        ->set('channelName', 'همه')
        ->call('createChannel');

    $channel = Channel::query()->firstOrFail();
    expect($channel->members()->pluck('users.id')->all())->toContain($admin->id, $other->id);
    expect($channel->members()->pluck('users.id')->all())->not->toContain($inactive->id);
});

test('a group creator who is not the main admin does not get the select-all shortcut', function () {
    $creator = User::factory()->create();
    Access::syncDefaults();
    $creator->assignRole('group-creator');
    $other = User::factory()->create();
    ChatSetting::current()->update(['group_creation_enabled' => true]);

    $this->actingAs($creator);

    Livewire::test(Sidebar::class)
        ->call('startCreate')
        ->assertDontSee('افزودن همه')
        ->call('selectAllGroupMembers')
        ->assertStatus(403);

    expect($other->id)->not->toBe($creator->id);
});
