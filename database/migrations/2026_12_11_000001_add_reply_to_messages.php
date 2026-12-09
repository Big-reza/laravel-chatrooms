<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reply support for direct and group messages.
 * reply_to_id has no foreign key on purpose: when the original is deleted the reply
 * stays and shows "original message deleted" instead of silently losing the link.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['messages', 'group_messages'] as $table) {
            if (! Schema::hasColumn($table, 'reply_to_id')) {
                Schema::table($table, function (Blueprint $blueprint): void {
                    $blueprint->unsignedBigInteger('reply_to_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['messages', 'group_messages'] as $table) {
            if (Schema::hasColumn($table, 'reply_to_id')) {
                Schema::table($table, function (Blueprint $blueprint): void {
                    $blueprint->dropColumn('reply_to_id');
                });
            }
        }
    }
};
