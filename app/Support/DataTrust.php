<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;

/** How much a patient may rely on the stock a pharmacy published. */
final class DataTrust
{
    public static function level(DateTimeInterface|string|null $updatedAt, DateTimeInterface $now, int $freshHours, int $agingHours): string
    {
        if ($updatedAt === null) {
            return 'stale';
        }

        $updated = $updatedAt instanceof DateTimeInterface
            ? $updatedAt
            : new DateTimeImmutable($updatedAt, $now->getTimezone());
        $hours = ($now->getTimestamp() - $updated->getTimestamp()) / 3600;

        return match (true) {
            $hours <= $freshHours => 'fresh',
            $hours <= $agingHours => 'aging',
            default => 'stale',
        };
    }
}
