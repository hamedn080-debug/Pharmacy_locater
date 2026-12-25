<?php

namespace App\Support;

final class Geo
{
    private const EARTH_KM = 6371.0;

    /** Haversine: distance over the surface of the earth, in kilometres. */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_KM * asin(min(1.0, sqrt($a)));
    }

    /**
     * A cheap square around the point, so that MySQL can use an index and
     * discard far pharmacies before the exact distance is calculated.
     *
     * @return array{float, float, float, float} min lat, max lat, min lng, max lng
     */
    public static function boundingBox(float $lat, float $lng, float $km): array
    {
        $dLat = rad2deg($km / self::EARTH_KM);
        $dLng = $dLat / max(0.01, cos(deg2rad($lat)));

        return [$lat - $dLat, $lat + $dLat, $lng - $dLng, $lng + $dLng];
    }
}
