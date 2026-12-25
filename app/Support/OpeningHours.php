<?php

namespace App\Support;

use DateTimeInterface;

final class OpeningHours
{
    /**
     * @param  iterable<object{day_of_week: int, opens_at: string, closes_at: string}>  $periods
     */
    public static function isOpen(bool $is24h, iterable $periods, DateTimeInterface $now): bool
    {
        if ($is24h) {
            return true;
        }

        $today = (int) $now->format('w');           // 0 = Sunday, same as the table
        $yesterday = ($today + 6) % 7;
        $time = $now->format('H:i:s');

        foreach ($periods as $p) {
            $opens = self::seconds($p->opens_at);
            $closes = self::seconds($p->closes_at);
            $crossesMidnight = $closes < $opens;

            if ((int) $p->day_of_week === $today
                && $time >= $opens && ($crossesMidnight || $time < $closes)) {
                return true;
            }
            // 01:00 on Monday may still belong to Sunday's 16:00 - 02:00 shift.
            if ($crossesMidnight && (int) $p->day_of_week === $yesterday && $time < $closes) {
                return true;
            }
        }

        return false;
    }

    private static function seconds(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : substr($time, 0, 8);
    }
}
