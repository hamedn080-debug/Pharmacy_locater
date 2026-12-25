<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;

/** A chart needs every day, also the days when nothing happened and the database returns no row. */
final class DailySeries
{
    public const DAYS = 14;

    /**
     * @param  iterable<object>  $rows  each with ->day (Y-m-d) and the columns below
     * @param  array<int, string>  $columns
     * @return array<int, array<string, int|string>> oldest day first, today last
     */
    public static function fill(iterable $rows, array $columns, DateTimeInterface $today): array
    {
        $byDay = [];
        foreach ($rows as $row) {
            $byDay[substr((string) $row->day, 0, 10)] = $row;
        }

        $series = [];
        for ($i = self::DAYS - 1; $i >= 0; $i--) {
            $day = DateTimeImmutable::createFromInterface($today)->modify("-{$i} days")->format('Y-m-d');
            $point = ['day' => $day];
            foreach ($columns as $column) {
                $point[$column] = (int) ($byDay[$day]->$column ?? 0);
            }
            $series[] = $point;
        }

        return $series;
    }
}
