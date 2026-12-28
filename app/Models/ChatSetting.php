<?php

namespace App\Models;

use App\Support\ChatCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property bool $login_enabled
 * @property bool $registration_enabled
 * @property bool $group_creation_enabled
 * @property bool $channel_creation_enabled
 * @property bool $chat_open
 * @property bool $private_open
 * @property bool $group_open
 * @property bool $channel_open
 * @property bool $block_enabled
 * @property bool $media_enabled
 * @property bool $purge_enabled
 * @property Carbon|null $purge_at
 * @property int $purge_every_hours
 * @property bool $purge_show_countdown
 * @property int $poll_private
 * @property int $poll_group
 * @property int $poll_channel
 * @property int $poll_sidebar
 */
class ChatSetting extends Model
{
    /** scope => the column that closes that part of the chat for everybody */
    public const OPEN_COLUMNS = [
        'all' => 'chat_open',
        'private' => 'private_open',
        'group' => 'group_open',
        'channel' => 'channel_open',
    ];

    /** scope => the column that holds its polling interval, in seconds (0 = off) */
    public const POLL_COLUMNS = [
        'private' => 'poll_private',
        'group' => 'poll_group',
        'channel' => 'poll_channel',
        'sidebar' => 'poll_sidebar',
    ];

    /** Used when the settings row or a column is missing. */
    public const POLL_DEFAULTS = ['private' => 2, 'group' => 3, 'channel' => 3, 'sidebar' => 60];

    /** Lowest and highest interval the admin may set, in seconds. */
    public const POLL_MIN = 0;

    public const POLL_MAX = 300;

    private const POLL_CACHE_KEY = 'chat-poll-intervals-v1';

    protected $fillable = ['login_enabled', 'registration_enabled', 'group_creation_enabled', 'channel_creation_enabled', 'chat_open', 'private_open', 'group_open', 'channel_open', 'block_enabled', 'media_enabled', 'purge_enabled', 'purge_at', 'purge_every_hours', 'purge_show_countdown', 'poll_private', 'poll_group', 'poll_channel', 'poll_sidebar'];

    protected function casts(): array
    {
        return ['login_enabled' => 'boolean', 'registration_enabled' => 'boolean', 'group_creation_enabled' => 'boolean', 'channel_creation_enabled' => 'boolean',
            'chat_open' => 'boolean', 'private_open' => 'boolean', 'group_open' => 'boolean', 'channel_open' => 'boolean', 'block_enabled' => 'boolean', 'media_enabled' => 'boolean',
            'purge_enabled' => 'boolean', 'purge_at' => 'datetime', 'purge_every_hours' => 'integer', 'purge_show_countdown' => 'boolean',
            'poll_private' => 'integer', 'poll_group' => 'integer', 'poll_channel' => 'integer', 'poll_sidebar' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            self::forget();
        });

        static::deleted(function (): void {
            self::forget();
        });
    }

    /** Drop the memoized row (tests, workers and after external changes). */
    public static function forget(): void
    {
        ChatCache::forget(self::POLL_CACHE_KEY);

        if (app()->resolved(self::class)) {
            app()->forgetInstance(self::class);
        }
    }

    /**
     * Seconds between two polls, per part of the chat. Cached for ten minutes and
     * cleared by forget() on every save, so the poll path never reads the settings row.
     *
     * @return array{private: int, group: int, channel: int, sidebar: int}
     */
    public static function pollIntervals(): array
    {
        $intervals = ChatCache::remember(self::POLL_CACHE_KEY, 600, fn (): array => self::intervalValues());

        return is_array($intervals) ? $intervals : self::intervalValues();
    }

    /** Interval of one part; an unknown scope falls back to the default. */
    public static function pollSeconds(string $scope): int
    {
        return self::pollIntervals()[$scope] ?? self::POLL_DEFAULTS['group'];
    }

    /** @return array{private: int, group: int, channel: int, sidebar: int} */
    private static function intervalValues(): array
    {
        $settings = self::current();
        $values = [];

        foreach (self::POLL_COLUMNS as $scope => $column) {
            $values[$scope] = max(self::POLL_MIN, min(self::POLL_MAX, (int) ($settings->{$column} ?? self::POLL_DEFAULTS[$scope])));
        }

        return $values;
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
                'block_enabled' => true,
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
