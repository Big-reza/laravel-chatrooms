<?php

namespace App\Support;

/**
 * Small message markup: fenced code blocks only.
 *
 * A body like "look:\n```php\necho 1;\n```" becomes two parts, so the bubble can show the
 * code in a monospace box with a copy button. Everything else stays plain text.
 */
class ChatMarkup
{
    private const FENCE = '```';

    /** The body on one line, without code fences (used for reply and menu previews). */
    public static function plain(string $body): string
    {
        $text = preg_replace('/```[^\n`]*\n?/', '', $body) ?? $body;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * Split a body into parts: ['type' => 'text'|'code', 'text' => string].
     *
     * @return list<array{type: string, text: string}>
     */
    public static function parts(string $body): array
    {
        if (! str_contains($body, self::FENCE)) {
            return [['type' => 'text', 'text' => $body]];
        }

        $parts = [];
        $offset = 0;
        $length = strlen($body);

        while ($offset < $length && preg_match('/```[^\n`]*\n?/', $body, $match, PREG_OFFSET_CAPTURE, $offset) === 1) {
            $fenceAt = $match[0][1];
            $codeAt = $fenceAt + strlen($match[0][0]);

            if ($fenceAt > $offset) {
                $parts[] = ['type' => 'text', 'text' => substr($body, $offset, $fenceAt - $offset)];
            }

            $closeAt = strpos($body, self::FENCE, $codeAt);
            $code = $closeAt === false ? substr($body, $codeAt) : substr($body, $codeAt, $closeAt - $codeAt);
            $parts[] = ['type' => 'code', 'text' => rtrim($code, "\r\n")];
            $offset = $closeAt === false ? $length : $closeAt + strlen(self::FENCE);
        }

        if ($offset < $length) {
            $parts[] = ['type' => 'text', 'text' => substr($body, $offset)];
        }

        return array_values(array_filter(
            $parts,
            fn (array $part): bool => $part['type'] === 'code' || trim($part['text']) !== '',
        ));
    }
}
