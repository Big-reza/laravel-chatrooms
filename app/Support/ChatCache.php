<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Small cache layer for the polling hot path.
 *
 * The database cache store costs one query per read, so with that store (or "null")
 * the cache is skipped and the callback runs directly. Only a store that is cheaper
 * than the query (file, redis, array) may be used here.
 */
class ChatCache
{
    /** Stores where a cache read is not cheaper than the query it replaces. */
    private const SLOW_STORES = ['database', 'null'];

    public static function usable(): bool
    {
        return ! in_array(config('cache.default'), self::SLOW_STORES, true);
    }

    public static function remember(string $key, int $seconds, Closure $callback): mixed
    {
        if (! self::usable()) {
            return $callback();
        }

        return Cache::remember($key, now()->addSeconds($seconds), $callback);
    }

    public static function put(string $key, mixed $value, int $seconds): void
    {
        if (! self::usable()) {
            return;
        }

        Cache::put($key, $value, now()->addSeconds($seconds));
    }

    public static function forget(string $key): void
    {
        if (! self::usable()) {
            return;
        }

        Cache::forget($key);
    }
}
