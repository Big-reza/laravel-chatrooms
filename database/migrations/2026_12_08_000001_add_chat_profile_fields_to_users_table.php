<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'uuid')) {
                $table->uuid('uuid')->nullable();
            }
            if (! Schema::hasColumn('users', 'image')) {
                $table->string('image')->nullable();
            }
        });

        if (! Schema::hasIndex('users', ['uuid'])) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unique('uuid');
            });
        }

        DB::table('users')->whereNull('uuid')->orderBy('id')->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update(['uuid' => (string) Str::uuid()]);
            }
        });
    }

    public function down(): void
    {
        // Keep profile columns on rollback because adopted V2 databases may already own them.
    }
};
