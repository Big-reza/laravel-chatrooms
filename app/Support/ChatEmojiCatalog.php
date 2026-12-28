<?php

namespace App\Support;

/** Emoji list for the composer picker. Every emoji is drawn from a local SVG in /public/emojis/twemoji. */
class ChatEmojiCatalog
{
    /** @var array<int, array{name: string, icon: string, items: array<int, string>}>|null */
    private static ?array $categories = null;

    /** @return array<int, array{name: string, icon: string, items: array<int, string>}> */
    public static function categories(): array
    {
        return self::$categories ??= require resource_path('data/chat-emojis.php');
    }

    /** Local SVG URL of one emoji, or null when that emoji has no local file. */
    public static function image(string $emoji): ?string
    {
        $name = self::filename($emoji);

        if ($name === null) {
            return null;
        }

        $path = 'emojis/twemoji/'.$name.'.svg';

        return is_file(public_path($path)) ? asset($path) : null;
    }

    /** Twemoji file name: lowercase hex code points, joined by "-", variation selectors dropped. */
    public static function filename(string $emoji): ?string
    {
        if ($emoji === '') {
            return null;
        }

        $utf32 = iconv('UTF-8', 'UTF-32BE', $emoji);

        if ($utf32 === false) {
            return null;
        }

        $codepoints = unpack('N*', $utf32);

        if ($codepoints === false) {
            return null;
        }

        $parts = [];

        foreach ($codepoints as $codepoint) {
            if ($codepoint === 0xFE0F) {
                continue;
            }

            $parts[] = dechex($codepoint);
        }

        return $parts === [] ? null : implode('-', $parts);
    }
}
