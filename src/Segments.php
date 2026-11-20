<?php

declare(strict_types=1);

namespace MacraSMS;

/** SMS part counting, the same rules MacraSMS charges credits by. */
final class Segments
{
    private const GSM_BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞ\x1BÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
    private const GSM_EXTENDED = "^{}\\[~]|€";

    public static function count(string $text): int
    {
        if ($text === '') {
            return 1;
        }
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $gsm = true;
        $units = 0;
        foreach ($chars as $c) {
            if (mb_strpos(self::GSM_EXTENDED, $c, 0, 'UTF-8') !== false) {
                $units += 2;
            } elseif (mb_strpos(self::GSM_BASIC, $c, 0, 'UTF-8') !== false) {
                $units += 1;
            } else {
                $gsm = false;
                break;
            }
        }
        if ($gsm) {
            return $units <= 160 ? 1 : (int) ceil($units / 153);
        }
        $n = count($chars);
        return $n <= 70 ? 1 : (int) ceil($n / 67);
    }
}
