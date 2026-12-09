<?php

namespace App\Support;

class ChatEmojiCatalog
{
    public static function flagImage(string $emoji): ?string
    {
        if (! preg_match('/^[\x{1F1E6}-\x{1F1FF}]{2}$/u', $emoji)) {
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

        $filename = implode('-', array_map(
            static fn (int $codepoint): string => dechex($codepoint),
            $codepoints,
        ));

        return "https://cdnjs.cloudflare.com/ajax/libs/twemoji/14.0.2/svg/{$filename}.svg";
    }
}
