<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatSetting extends Model
{
    /** scope => the column that closes that part of the chat for everybody */
    public const OPEN_COLUMNS = [
        'all' => 'chat_open',
        'private' => 'private_open',
        'group' => 'group_open',
        'channel' => 'channel_open',
    ];

    protected $fillable = ['login_enabled', 'registration_enabled', 'group_creation_enabled', 'channel_creation_enabled', 'chat_open', 'private_open', 'group_open', 'channel_open', 'media_enabled', 'purge_enabled', 'purge_at', 'purge_every_hours', 'purge_show_countdown'];

    protected function casts(): array
    {
        return ['login_enabled' => 'boolean', 'registration_enabled' => 'boolean', 'group_creation_enabled' => 'boolean', 'channel_creation_enabled' => 'boolean',
            'chat_open' => 'boolean', 'private_open' => 'boolean', 'group_open' => 'boolean', 'channel_open' => 'boolean', 'media_enabled' => 'boolean',
            'purge_enabled' => 'boolean', 'purge_at' => 'datetime', 'purge_every_hours' => 'integer', 'purge_show_countdown' => 'boolean'];
    }

    /** Drop the memoized row (tests, workers and after external changes). */
    public static function forget(): void
    {
        if (app()->resolved(self::class)) {
            app()->forgetInstance(self::class);
        }
    }

    /**
     * The single settings row, memoized for the current request.
     * A scoped container binding is cleared by Laravel between requests and tests.
     */
    public static function current(): self
    {
        if (! app()->bound(self::class)) {
            app()->scoped(self::class, fn (): self => static::query()->firstOrCreate(['id' => 1], [
                'login_enabled' => true,
                'registration_enabled' => true,
                'group_creation_enabled' => true,
                'channel_creation_enabled' => false,
                'chat_open' => true,
                'private_open' => true,
                'group_open' => true,
                'channel_open' => true,
                'media_enabled' => true,
            ]));
        }

        return app(self::class);
    }

    /** Is sending open for everybody in this part of the chat? "all" is the master switch. */
    public function openFor(string $scope): bool
    {
        $column = self::OPEN_COLUMNS[$scope] ?? 'chat_open';

        if ($scope === 'all') {
            return (bool) $this->chat_open;
        }

        return (bool) $this->chat_open && (bool) $this->{$column};
    }
}
