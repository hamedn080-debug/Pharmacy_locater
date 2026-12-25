<?php

namespace App\Support;

/**
 * Turns a search term or a medicine name into one comparable form, so that
 * "أموكسيسيلين", "اموكسيسيلين" and "AMOXICILLIN " match what is stored.
 */
final class ArabicNormalizer
{
    private const LETTERS = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
        'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    public static function normalize(?string $text): string
    {
        $text = mb_strtolower($text ?? '', 'UTF-8');
        // Diacritics and the tatweel stretch character carry no meaning in a search.
        $text = preg_replace('/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', $text);
        $text = strtr($text, self::LETTERS);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return trim($text);
    }
}
