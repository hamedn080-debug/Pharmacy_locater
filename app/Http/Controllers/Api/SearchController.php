<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MedicineSearch;
use App\Services\PharmacyFinder;
use App\Support\ArabicNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SearchController extends Controller
{
    public function __construct(private readonly MedicineSearch $search, private readonly PharmacyFinder $finder) {}

    /** GET /api/v1/search?q=&city_id=&lat=&lng=&radius_km=&open_now=&available_only=&sort=&refine= */
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
            'sort' => ['nullable', Rule::in(['distance', 'price', 'availability'])],
            'available_only' => ['nullable', 'boolean'],
            'refine' => ['nullable', 'boolean'],
        ] + PharmacyController::FILTERS);

        $matches = $this->search->find($data['q']);
        $sure = array_values(array_filter($matches, static fn ($m) => $m->score >= (float) config('pharmaconnect.search.sure_score')));
        $alternatives = $this->search->alternatives($sure);
        $pharmacies = $sure === [] ? [] : $this->finder->pharmacies($data);
        $offers = $this->finder->offers(
            array_map(static fn ($m) => (int) $m->id, [...$sure, ...$alternatives]),
            $pharmacies, $data['sort'] ?? 'distance', $request->boolean('available_only', true)
        );

        if (! $request->boolean('refine')) {          // changing a filter is not a new demand
            $this->log($data, $sure, $offers);
        }

        return response()->json([
            'medicines' => array_map(self::medicine(...), $sure),
            'alternatives' => array_map(self::medicine(...), $alternatives),
            'did_you_mean' => $sure === [] ? array_map(static fn ($m) => $m->name_ar, array_slice($matches, 0, 3)) : [],
            'offers' => $offers,
            'pharmacies' => (object) array_intersect_key($pharmacies, array_flip(array_column($offers, 'pharmacy_id'))),
        ]);
    }

    /** @return array<string, mixed> what the browser may know about a medicine */
    public static function medicine(object $m): array
    {
        return [
            'id' => (int) ($m->medicine_id ?? $m->id), 'name_ar' => $m->name_ar, 'name_en' => $m->name_en,
            'form' => $m->dosage_form, 'pack' => $m->pack_size, 'dispensing' => $m->dispensing_type,
        ];
    }

    /** What was wanted, where, and how much was found. Never who asked, nor the exact position. */
    private function log(array $data, array $sure, array $offers): void
    {
        DB::table('search_logs')->insert([
            'term' => $data['q'],
            'normalized_term' => mb_substr(ArabicNormalizer::normalize($data['q']), 0, 150),
            'medicine_id' => $sure[0]->id ?? null,
            'city_id' => $data['city_id'] ?? null,
            'results_count' => count(array_filter($offers, static fn ($o) => $o['level'] !== 'none')),
            'created_at' => now(),
        ]);
    }
}
