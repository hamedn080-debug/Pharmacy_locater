<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PharmacyFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NearbyController extends Controller
{
    /** GET /api/v1/nearby: the first screen, before any search. Same shape as a search result. */
    public function __invoke(Request $request, PharmacyFinder $finder): JsonResponse
    {
        $pharmacies = $finder->pharmacies($request->validate(PharmacyController::FILTERS));
        $rows = $finder->showcase($pharmacies);
        $shown = array_flip(array_map(static fn ($r) => (int) $r->offer_id, $rows));

        // offers() decides what may be published, so the numbers are built in one place only.
        $offers = array_values(array_filter(
            $finder->offers(array_values(array_unique(array_map(static fn ($r) => (int) $r->medicine_id, $rows))), $pharmacies),
            static fn ($o) => isset($shown[$o['offer_id']])
        ));
        usort($offers, static fn ($a, $b) => $shown[$a['offer_id']] <=> $shown[$b['offer_id']]);

        return response()->json([
            'medicines' => array_values(array_column(array_map(SearchController::medicine(...), $rows), null, 'id')),
            'offers' => $offers,
            'pharmacies' => (object) $pharmacies,
        ]);
    }
}
