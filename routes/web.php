<?php

use App\Http\Controllers\ChatMediaController;
use App\Http\Controllers\SetupController;
use App\Livewire\Admin\ChatAccess as AdminChatAccess;
use App\Livewire\Admin\Chats as AdminChats;
use App\Livewire\Admin\Conversation as AdminConversation;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\Roles as AdminRoles;
use App\Livewire\Admin\Users as AdminUsers;
use App\Livewire\Channels\Show as ChannelShow;
use App\Livewire\Chat\Contacts;
use App\Livewire\Chat\Show;
use App\Livewire\Groups\Show as GroupShow;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::livewire('/', Contacts::class)->name('home');
    // First-run: claim the admin role (no SSH needed).
    Route::get('/setup', [SetupController::class, 'show'])->name('setup');
    Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:5,1')->name('setup.store');

    Route::redirect('/dashboard', '/')->name('dashboard');
    Route::redirect('/groups', '/?tab=groups')->name('groups.index');

    Route::livewire('/chat-with/{uuid}', Show::class)->name('chat.show');
    Route::livewire('/groups/{group}', GroupShow::class)->name('groups.show');
    Route::livewire('/channels/{channel}', ChannelShow::class)->name('channels.show');

    Route::get('/media/direct/{message}', [ChatMediaController::class, 'direct'])->name('media.direct');
    Route::get('/media/avatars/{file}', [ChatMediaController::class, 'avatar'])->name('media.avatar');
    Route::get('/media/groups/{message}', [ChatMediaController::class, 'group'])->name('media.group');
    Route::get('/media/channels/{message}', [ChatMediaController::class, 'channel'])->name('media.channel');

    Route::middleware('permission:admin.access')->prefix('admin')->name('admin.')->group(function (): void {
        Route::livewire('/', AdminDashboard::class)->name('dashboard');
        Route::livewire('/users', AdminUsers::class)->middleware('permission:users.manage')->name('users');
        Route::livewire('/roles', AdminRoles::class)->middleware('permission:roles.manage')->name('roles');
        Route::livewire('/chats', AdminChats::class)->middleware('permission:chats.view-any')->name('chats');
        Route::livewire('/chat-access', AdminChatAccess::class)->middleware('permission:settings.manage')->name('chat-access');
        Route::livewire('/conversations/{conversation}', AdminConversation::class)->middleware('permission:chats.view-any')->name('conversations.show');
    });
});

require __DIR__.'/settings.php';
