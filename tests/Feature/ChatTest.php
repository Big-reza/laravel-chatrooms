<?php

use App\Livewire\Chat\Messages;
use App\Livewire\Chat\Show;
use App\Models\Conversation;
use App\Models\User;
use App\Support\ChatEmojiCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
});

test('authenticated users can open another user chat', function () {
    $currentUser = User::factory()->create();
    $recipient = User::factory()->create();

    $response = $this->actingAs($currentUser)->get(route('chat.show', $recipient->uuid));

    $response->assertOk()->assertSee($recipient->name)->assertSee('wire:poll.2s.keep-alive', false);
});

test('sending a chat message persists it and clears the composer', function () {
    $currentUser = User::factory()->create();
    $recipient = User::factory()->create();
    $this->actingAs($currentUser);

    Livewire::test(Show::class, ['uuid' => $recipient->uuid])
        ->set('message', 'سلام دنیا')
        ->call('sendMessage')
        ->assertSet('message', '');

    $conversation = Conversation::query()->firstOrFail();
    $this->assertDatabaseHas('messages', [
        'conversation_id' => $conversation->id,
        'sender_id' => $currentUser->id,
        'body' => 'سلام دنیا',
    ]);

    Livewire::test(Messages::class, ['conversationId' => $conversation->id])
        ->assertSee('سلام دنیا');
});

test('the emoji picker uses local files and not a CDN', function () {
    $currentUser = User::factory()->create();
    $recipient = User::factory()->create();

    $this->actingAs($currentUser)->get(route('chat.show', $recipient->uuid))
        ->assertOk()
        ->assertSee('data-emoji-base', false)
        ->assertDontSee('cdnjs', false);

    $missing = [];

    foreach (ChatEmojiCatalog::categories() as $category) {
        foreach (array_merge($category['items'], [$category['icon']]) as $emoji) {
            if (ChatEmojiCatalog::image($emoji) === null) {
                $missing[] = $emoji;
            }
        }
    }

    expect($missing)->toBe([]);
});

test('a fenced code block is shown as a code box, not as raw text', function () {
    $currentUser = User::factory()->create();
    $recipient = User::factory()->create();
    $conversation = Conversation::forUsers((int) $currentUser->id, (int) $recipient->id);
    $conversation->messages()->create([
        'sender_id' => $currentUser->id,
        'body' => "این را ببین:\n```php\necho 1;\n```",
    ]);

    $this->actingAs($currentUser);

    Livewire::test(Messages::class, ['conversationId' => $conversation->id])
        ->assertSee('class="msg-code"', false)
        ->assertSee('echo 1;')
        ->assertDontSee('```', false);
});

test('users cannot read a conversation they do not belong to', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    $outsider = User::factory()->create();
    $conversation = Conversation::forUsers((int) $first->id, (int) $second->id);

    $this->actingAs($outsider);

    Livewire::test(Messages::class, ['conversationId' => $conversation->id])
        ->assertStatus(404);
});

test('registration creates a user with a chat uuid', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Chat User',
        'email' => 'chat-user@example.com',
        'password' => 'test-password',
        'password_confirmation' => 'test-password',
    ]);

    $response->assertRedirect();
    $user = User::query()->where('email', 'chat-user@example.com')->firstOrFail();
    $this->assertNotEmpty($user->uuid);
    $this->assertAuthenticatedAs($user);
});
