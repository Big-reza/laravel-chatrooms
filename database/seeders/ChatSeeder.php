<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;

class ChatSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::factory()->count(3)->create();
        $users->each->assignRole('user');
        $conversation = Conversation::forUsers((int) $users[0]->id, (int) $users[1]->id);
        Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $users[0]->id,
            'body' => 'سلام! این گفتگوی نمونه برای محیط محلی است.',
        ]);
        $conversation->forceFill(['last_message_at' => now()])->save();
    }
}
