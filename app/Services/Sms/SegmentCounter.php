<?php

namespace App\Services\Sms;

/**
 * Accurate GSM-7 vs UCS-2 detection and segment counting.
 *
 * GSM-7  : 160 chars single / 153 per part when concatenated.
 *          Extension-table chars ( ^ { } \ [ ] ~ | € ) take 2 units each.
 * UCS-2  : 70 chars single / 67 per part when concatenated.
 * Counting is done on Unicode code points (not bytes), so emoji/CJK count correctly.
 */
class SegmentCounter
{
    // GSM 03.38 basic character set.
    private const GSM_BASIC =
        "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞ ÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?"
        . "¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";

    // Characters that exist only in the GSM extension table (2 units each).
    private const GSM_EXTENDED = "^{}\\[~]|€";

    /**
     * @return array{encoding:string, length:int, segments:int, per_segment:int}
     */
    public static function analyse(string $text): array
    {
        $chars = self::codePoints($text);
        $isGsm = self::isGsm7($chars);

        if ($isGsm) {
            $units = 0;
            foreach ($chars as $c) {
                $units += (mb_strpos(self::GSM_EXTENDED, $c) !== false) ? 2 : 1;
            }
            $single = 160;
            $multi = 153;
            $encoding = 'GSM7';
        } else {
            $units = count($chars);
            $single = 70;
            $multi = 67;
            $encoding = 'UCS2';
        }

        if ($units === 0) {
            $segments = 0;
        } elseif ($units <= $single) {
            $segments = 1;
        } else {
            $segments = (int) ceil($units / $multi);
        }

        return [
            'encoding' => $encoding,
            'length' => $units,
            'segments' => $segments,
            'per_segment' => $segments <= 1 ? $single : $multi,
        ];
    }

    public static function segments(string $text): int
    {
        return self::analyse($text)['segments'];
    }

    public static function encoding(string $text): string
    {
        return self::analyse($text)['encoding'];
    }

    /** @param string[] $chars */
    private static function isGsm7(array $chars): bool
    {
        foreach ($chars as $c) {
            if (mb_strpos(self::GSM_BASIC, $c) === false
                && mb_strpos(self::GSM_EXTENDED, $c) === false) {
                return false;
            }
        }
        return true;
    }

    /** @return string[] one entry per Unicode code point */
    private static function codePoints(string $text): array
    {
        $len = mb_strlen($text, 'UTF-8');
        $out = [];
        for ($i = 0; $i < $len; $i++) {
            $out[] = mb_substr($text, $i, 1, 'UTF-8');
        }
        return $out;
    }
}
