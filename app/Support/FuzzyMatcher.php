<?php

namespace App\Support;

/**
 * Scores how well a misspelled term matches a medicine's normalised search text.
 * Works on letters, not bytes, because levenshtein() alone counts one Arabic
 * letter as two characters.
 */
final class FuzzyMatcher
{
    /** Between 0 (nothing in common) and 1 (every word found exactly). */
    public static function score(string $normalizedTerm, string $searchText): float
    {
        $words = array_filter(explode(' ', $normalizedTerm), static fn ($w) => $w !== '');
        $targets = array_unique(explode(' ', $searchText));

        if ($words === [] || $searchText === '') {
            return 0.0;
        }

        $total = 0.0;
        $weight = 0;
        foreach ($words as $word) {
            $best = 0.0;
            foreach ($targets as $target) {
                $best = max($best, self::similarity($word, $target));
            }
            $length = mb_strlen($word);      // "panadol 500": the name matters more than the number
            $total += $best * $length;
            $weight += $length;
        }

        return $total / $weight;
    }

    private static function similarity(string $word, string $target): float
    {
        if ($word === $target) {
            return 1.0;
        }

        $a = mb_strlen($word);
        $b = mb_strlen($target);
        // While the patient is still typing, a correct beginning is a good match.
        if ($a >= 3 && str_starts_with($target, $word)) {
            return 0.90 + 0.09 * ($a / $b);
        }
        if ($a < 3 || $b < 3) {
            return 0.0;                      // two letters are too few to forgive a mistake
        }

        return 1 - self::distance($word, $target) / max($a, $b);
    }

    private static function distance(string $a, string $b): int
    {
        $map = [];
        $encode = static function (string $text) use (&$map): string {
            $out = '';
            foreach (mb_str_split($text) as $char) {
                $map[$char] ??= chr(count($map) % 256);
                $out .= $map[$char];
            }

            return $out;
        };

        return levenshtein($encode($a), $encode($b));
    }
}
