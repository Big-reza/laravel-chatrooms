<?php

use App\Livewire\Admin\ChatAccess as AdminChatAccess;
use App\Livewire\Chat\Show;
use App\Models\ChatRestriction;
use App\Models\ChatSetting;
use App\Models\Message;
use App\Models\User;
use App\Support\Access;
use App\Support\ChatAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    ChatSetting::forget();
});

test('closing the chat stops a normal user from sending messages', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();
    ChatSetting::current()->update(['chat_open' => false]);

    $this->actingAs($sender);

    Livewire::test(Show::class, ['uuid' => $recipient->uuid])
        ->set('message', 'سلام')
        ->call('sendMessage')
        ->assertHasErrors('message');

    expect(Message::query()->count())->toBe(0);
});

test('the main admin can send while the chat is closed', function () {
    $admin = User::factory()->create();
    Access::makeAdmin($admin);
    $recipient = User::factory()->create();
    ChatSetting::current()->update(['chat_open' => false]);

    $this->actingAs($admin);

    Livewire::test(Show::class, ['uuid' => $recipient->uuid])
        ->set('message', 'سلام مدیر')
        ->call('sendMessage')
        ->assertHasNoErrors();

    expect(Message::query()->count())->toBe(1);
});

test('a personal restriction blocks only the selected part of the chat', function () {
    $sender = User::factory()->create();
    ChatRestriction::query()->create(['user_id' => $sender->id, 'scope' => 'private']);

    expect(ChatAccess::canSend($sender, 'private'))->toBeFalse();
    expect(ChatAccess::canSend($sender, 'group'))->toBeTrue();
    expect(ChatAccess::canSend($sender, 'channel'))->toBeTrue();
});

test('an admin can close the chat everywhere from the access page', function () {
    $admin = User::factory()->create();
    Access::makeAdmin($admin);
    $this->actingAs($admin);

    Livewire::test(AdminChatAccess::class)
        ->assertSee('دسترسی گفتگو')
        ->call('toggleScope', 'all')
        ->assertSet('open.all', false);

    expect(ChatSetting::current()->chat_open)->toBeFalse();
});

test('closing only channels stops channel messages and keeps groups open', function () {
    $user = User::factory()->create();
    ChatSetting::current()->update(['channel_open' => false, 'chat_open' => true]);

    expect(ChatAccess::canSend($user, 'channel'))->toBeFalse();
    expect(ChatAccess::canSend($user, 'group'))->toBeTrue();
    expect(ChatAccess::canSend($user, 'private'))->toBeTrue();
});
