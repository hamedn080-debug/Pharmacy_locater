<?php

namespace Tests\Unit;

use App\Support\ArabicNormalizer;
use App\Support\CompositionKey;
use App\Support\DailySeries;
use App\Support\DataTrust;
use App\Support\Geo;
use App\Support\OpeningHours;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/** Pure rules: no database and no framework, so these run in milliseconds. */
class RulesTest extends TestCase
{
    public function test_arabic_spelling_variants_become_the_same_text(): void
    {
        $this->assertSame(ArabicNormalizer::normalize('اموكسيسيلين'), ArabicNormalizer::normalize('أموكسيسيلين'));
        $this->assertSame('بنادول 500', ArabicNormalizer::normalize('بَنـــادول ٥٠٠'));
    }

    public function test_composition_ignores_units_and_order_but_not_form(): void
    {
        $i = fn ($id, $value, $unit, $ml = null) => ['ingredient_id' => $id, 'value' => $value, 'unit' => $unit, 'per_ml' => $ml];

        $this->assertSame(CompositionKey::make('tablet', [$i(1, 500, 'mg')]), CompositionKey::make('tablet', [$i(1, 0.5, 'g')]));
        $this->assertSame(CompositionKey::make('syrup', [$i(1, 120, 'mg', 5)]), CompositionKey::make('syrup', [$i(1, 240, 'mg', 10)]));
        $this->assertSame(CompositionKey::make('tablet', [$i(1, 20, 'mg'), $i(2, 120, 'mg')]), CompositionKey::make('tablet', [$i(2, 120, 'mg'), $i(1, 20, 'mg')]));
        $this->assertNotSame(CompositionKey::make('tablet', [$i(1, 500, 'mg')]), CompositionKey::make('capsule', [$i(1, 500, 'mg')]));
    }

    public function test_a_shift_that_ends_after_midnight(): void
    {
        $sunday = [(object) ['day_of_week' => 0, 'opens_at' => '16:00:00', 'closes_at' => '02:00:00']];
        $open = fn (string $time) => OpeningHours::isOpen(false, $sunday, new DateTimeImmutable($time));

        $this->assertTrue($open('2026-12-27 23:30'));       // Sunday night
        $this->assertTrue($open('2026-12-28 01:30'));       // Monday, still Sunday's shift
        $this->assertFalse($open('2026-12-28 02:00'));
        $this->assertFalse($open('2026-12-27 01:30'));      // Sunday morning belongs to Saturday
    }

    public function test_a_chart_has_a_point_for_the_empty_days_too(): void
    {
        $series = DailySeries::fill([(object) ['day' => '2026-12-24', 'units' => '7']], ['units'], new DateTimeImmutable('2026-12-25'));

        $this->assertSame(DailySeries::DAYS, count($series));
        $this->assertSame(['day' => '2026-12-24', 'units' => 7], $series[12]);
        $this->assertSame(['day' => '2026-12-25', 'units' => 0], $series[13]);
    }

    public function test_trust_and_distance(): void
    {
        $now = new DateTimeImmutable('2026-12-25 12:00');
        $this->assertSame('fresh', DataTrust::level('2026-12-24 13:00:00', $now, 24, 72));
        $this->assertSame('aging', DataTrust::level('2026-12-23 12:00:00', $now, 24, 72));
        $this->assertSame('stale', DataTrust::level(null, $now, 24, 72));

        $this->assertEqualsWithDelta(111.2, Geo::distanceKm(15, 32, 16, 32), 0.5);    // one degree of latitude
    }
}
