<?php

use App\Livewire\Chat\Messages as ChatMessages;
use App\Livewire\Chat\Sidebar;
use App\Livewire\Groups\Messages as GroupMessages;
use App\Models\Conversation;
use App\Models\Group;
use App\Models\GroupMessage;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
});

test('a red dot shows for a new private message and goes away after the chat is opened', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $conversation = Conversation::forUsers($alice->id, $bob->id);
    Message::factory()->create(['conversation_id' => $conversation->id, 'sender_id' => $alice->id, 'body' => 'سلام']);

    $this->actingAs($bob);
    Livewire::test(Sidebar::class)->assertSee('class="dot"', false);

    Livewire::test(ChatMessages::class, ['conversationId' => $conversation->id]);

    Livewire::test(Sidebar::class)->assertDontSee('class="dot"', false);
});

test('your own message does not show a red dot', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $conversation = Conversation::forUsers($alice->id, $bob->id);
    Message::factory()->create(['conversation_id' => $conversation->id, 'sender_id' => $alice->id, 'body' => 'سلام']);

    $this->actingAs($alice);
    Livewire::test(Sidebar::class)->assertDontSee('class="dot"', false);
});

test('a red dot shows for a new group message and goes away after the group is opened', function () {
    $alice = User::factory()->create();
    $bob = User::factory()->create();
    $group = Group::query()->create(['created_by' => $alice->id, 'name' => 'تیم']);
    $group->members()->sync([$alice->id, $bob->id]);
    GroupMessage::query()->create(['group_id' => $group->id, 'sender_id' => $alice->id, 'body' => 'سلام']);

    $this->actingAs($bob);
    Livewire::test(Sidebar::class)->set('tab', 'groups')->assertSee('class="dot"', false);

    Livewire::test(GroupMessages::class, ['groupId' => $group->id]);

    Livewire::test(Sidebar::class)->set('tab', 'groups')->assertDontSee('class="dot"', false);
});
