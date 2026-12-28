<?php

use App\Livewire\Admin\ChatAccess as AdminChatAccess;
use App\Livewire\Chat\Show;
use App\Models\ChatSetting;
use App\Models\Message;
use App\Models\User;
use App\Models\UserBlock;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->withoutVite();
    ChatSetting::forget();
});

test('blocking a user stops both sides from sending private messages', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    $this->actingAs($first);

    Livewire::test(Show::class, ['uuid' => $second->uuid])
        ->call('blockUser')
        ->assertHasNoErrors();

    expect($first->hasBlocked((int) $second->id))->toBeTrue();

    Livewire::test(Show::class, ['uuid' => $second->uuid])
        ->assertSee('رفع بلاک')
        ->set('message', 'سلام')
        ->call('sendMessage')
        ->assertHasErrors('message');

    $this->actingAs($second);

    Livewire::test(Show::class, ['uuid' => $first->uuid])
        ->set('message', 'سلام')
        ->call('sendMessage')
        ->assertHasErrors('message');

    expect(Message::query()->count())->toBe(0);
});

test('unblocking a user opens the private chat again', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    UserBlock::query()->create(['blocker_id' => $first->id, 'blocked_id' => $second->id]);

    $this->actingAs($first);

    Livewire::test(Show::class, ['uuid' => $second->uuid])
        ->call('unblockUser')
        ->set('message', 'سلام')
        ->call('sendMessage')
        ->assertHasNoErrors();

    expect($first->hasBlocked((int) $second->id))->toBeFalse();
    expect(Message::query()->count())->toBe(1);
});

test('the block feature is on by default and the admin can turn it off', function () {
    expect(ChatSetting::current()->block_enabled)->toBeTrue();

    $admin = User::factory()->create();
    Access::makeAdmin($admin);
    $this->actingAs($admin);

    Livewire::test(AdminChatAccess::class)
        ->assertSet('blockEnabled', true)
        ->call('toggleBlocking')
        ->assertSet('blockEnabled', false);

    expect(ChatSetting::current()->block_enabled)->toBeFalse();
});

test('existing blocks have no effect while the admin turned the feature off', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    UserBlock::query()->create(['blocker_id' => $first->id, 'blocked_id' => $second->id]);
    ChatSetting::current()->update(['block_enabled' => false]);

    $this->actingAs($first);

    Livewire::test(Show::class, ['uuid' => $second->uuid])
        ->assertDontSee('رفع بلاک')
        ->set('message', 'سلام')
        ->call('sendMessage')
        ->assertHasNoErrors();

    expect(Message::query()->count())->toBe(1);
});

test('users cannot block when the admin turned the feature off', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();
    ChatSetting::current()->update(['block_enabled' => false]);

    $this->actingAs($first);

    Livewire::test(Show::class, ['uuid' => $second->uuid])
        ->call('blockUser')
        ->assertForbidden();

    expect(UserBlock::query()->count())->toBe(0);
});
