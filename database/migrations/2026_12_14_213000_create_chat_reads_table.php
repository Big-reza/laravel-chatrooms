<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Last message each user has seen in a conversation, group or channel.
        Schema::create('chat_reads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('scope', 10);
            $table->unsignedBigInteger('target_id');
            $table->unsignedBigInteger('last_read_id')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'scope', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_reads');
    }
};
