<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Hekmatinasser\Verta\Verta;
use Illuminate\Support\Facades\Date;

/**
 * Single place for every time the chat shows.
 *
 * Times are stored in UTC (app.timezone). People read them in Iran time with the
 * Persian calendar, so every screen formats through Verta here instead of calling
 * Carbon::format() directly.
 */
class ChatTime
{
    /** The timezone every person sees. */
    public const TIMEZONE = 'Asia/Tehran';

    /** Time of day, e.g. "14:30" on a message bubble. */
    public static function clock(?CarbonInterface $at): string
    {
        return self::verta($at)?->format('H:i') ?? '';
    }

    /** Day key used to group messages; it only has to compare equal for the same day. */
    public static function dayKey(?CarbonInterface $at): string
    {
        return self::verta($at)?->format('Y/m/d') ?? '';
    }

    /** Day separator label: "امروز" for today, otherwise the Jalali date. */
    public static function dayLabel(?CarbonInterface $at): string
    {
        $verta = self::verta($at);

        if (! $verta) {
            return '';
        }

        return $verta->isToday() ? 'امروز' : $verta->format('Y/m/d');
    }

    /** Sidebar stamp: the time for today, the Jalali date for older items. */
    public static function stamp(?CarbonInterface $at): string
    {
        $verta = self::verta($at);

        if (! $verta) {
            return '';
        }

        return $verta->isToday() ? $verta->format('H:i') : $verta->format('Y/m/d');
    }

    /** Full Jalali date and time, e.g. for the purge countdown banner. */
    public static function dateTime(?CarbonInterface $at): string
    {
        return self::verta($at)?->format('Y/m/d H:i') ?? '';
    }

    /** Current Iran clock, for the admin purge form hint. */
    public static function now(): string
    {
        return self::dateTime(Date::now());
    }

    /** Value for an <input type="datetime-local">, in Iran time. */
    public static function inputValue(?CarbonInterface $at): string
    {
        return $at ? $at->copy()->setTimezone(self::TIMEZONE)->format('Y-m-d\TH:i') : '';
    }

    /** Read a datetime-local value as Iran time and return the same moment in app (storage) time. */
    public static function parseInput(string $value): ?CarbonInterface
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return Date::parse($value, self::TIMEZONE)->setTimezone(config('app.timezone'));
    }

    /** The same moment as a Verta instance in Iran time; null when there is no date. */
    private static function verta(?CarbonInterface $at): ?Verta
    {
        if (! $at) {
            return null;
        }

        return new Verta($at->copy()->setTimezone(self::TIMEZONE));
    }
}
