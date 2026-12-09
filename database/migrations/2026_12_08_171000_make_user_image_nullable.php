<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'image')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('image')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Keep image nullable to avoid breaking accounts created without an avatar.
    }
};
