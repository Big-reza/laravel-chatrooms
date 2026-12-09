<?php

use App\Support\Access;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('chat_settings', 'purge_enabled')) {
                $table->boolean('purge_enabled')->default(false);
                $table->dateTime('purge_at')->nullable();
                $table->unsignedInteger('purge_every_hours')->default(0); // 0 = one time only
                $table->boolean('purge_show_countdown')->default(true);
            }
        });

        // New permissions + sensible defaults for roles that already exist.
        Access::ensurePermissions();

        $grants = [
            'user' => ['messages.delete-own'],
            'group-creator' => ['messages.delete-own'],
            'group-manager' => ['messages.delete-own', 'messages.delete-any'],
            'moderator' => ['messages.delete-own', 'messages.delete-any'],
        ];
        foreach ($grants as $name => $permissions) {
            Role::query()->where('name', $name)->where('guard_name', 'web')->first()?->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('chat_settings', function (Blueprint $table): void {
            $table->dropColumn(['purge_enabled', 'purge_at', 'purge_every_hours', 'purge_show_countdown']);
        });
    }
};
