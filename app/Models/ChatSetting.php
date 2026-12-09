<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatSetting extends Model
{
    protected $fillable = ['login_enabled', 'registration_enabled', 'group_creation_enabled', 'media_enabled', 'purge_enabled', 'purge_at', 'purge_every_hours', 'purge_show_countdown'];

    private static ?self $instance = null;

    protected static function booted(): void
    {
        static::saved(fn () => self::$instance = null);
    }

    protected function casts(): array
    {
        return ['login_enabled' => 'boolean', 'registration_enabled' => 'boolean', 'group_creation_enabled' => 'boolean', 'media_enabled' => 'boolean',
            'purge_enabled' => 'boolean', 'purge_at' => 'datetime', 'purge_every_hours' => 'integer', 'purge_show_countdown' => 'boolean'];
    }

    /** Single settings row, memoized per request. */
    public static function current(): self
    {
        return self::$instance ??= static::query()->firstOrCreate(['id' => 1], [
            'login_enabled' => true,
            'registration_enabled' => true,
            'group_creation_enabled' => true,
            'media_enabled' => true,
        ]);
    }
}
