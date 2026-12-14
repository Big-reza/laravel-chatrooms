<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_settings', function (Blueprint $table): void {
            // Seconds between two polls per part. 0 turns polling off for that part.
            $table->unsignedTinyInteger('poll_private')->default(2);
            $table->unsignedTinyInteger('poll_group')->default(3);
            $table->unsignedTinyInteger('poll_channel')->default(3);
            $table->unsignedTinyInteger('poll_sidebar')->default(60);
        });
    }

    public function down(): void
    {
        Schema::table('chat_settings', function (Blueprint $table): void {
            $table->dropColumn(['poll_private', 'poll_group', 'poll_channel', 'poll_sidebar']);
        });
    }
};
