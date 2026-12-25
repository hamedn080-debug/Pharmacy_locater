<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy;
use App\Services\PharmacyFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PharmacyController extends Controller
{
    public const FILTERS = [
        'city_id' => ['nullable', 'integer', 'exists:cities,id'],
        'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
        'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
        'radius_km' => ['nullable', 'numeric', 'between:0.5,200'],
        'open_now' => ['nullable', 'boolean'],
    ];

    public function __construct(private readonly PharmacyFinder $finder) {}

    /** GET /api/v1/pharmacies: what the map shows before any search. */
    public function index(Request $request): JsonResponse
    {
        return response()->json(['pharmacies' => (object) $this->finder->pharmacies($request->validate(self::FILTERS))]);
    }

    public function show(Pharmacy $pharmacy): JsonResponse
    {
        $visible = $this->finder->pharmacies()[$pharmacy->id] ?? abort(404);

        return response()->json($visible + ['hours' => $pharmacy->hours()->get(['day_of_week', 'opens_at', 'closes_at'])]);
    }
}
