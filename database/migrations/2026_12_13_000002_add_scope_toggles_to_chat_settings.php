<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_settings', function (Blueprint $table): void {
            $table->boolean('private_open')->default(true)->after('chat_open');
            $table->boolean('group_open')->default(true)->after('private_open');
            $table->boolean('channel_open')->default(true)->after('group_open');
        });

        // Only roles with the "channels.create" permission create channels until the admin allows everybody.
        DB::table('chat_settings')->update(['channel_creation_enabled' => false]);
    }

    public function down(): void
    {
        Schema::table('chat_settings', function (Blueprint $table): void {
            $table->dropColumn(['private_open', 'group_open', 'channel_open']);
        });
    }
};
