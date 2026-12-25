<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AvailabilityRequest;
use App\Models\CustomerInteraction;
use App\Models\Medicine;
use App\Models\Pharmacy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** The customer side of the CRM: waiting lists, messages to pharmacies, notifications. */
class CustomerController extends Controller
{
    public function requests(Request $request): JsonResponse
    {
        return response()->json(['requests' => DB::table('availability_requests AS a')
            ->join('medicines AS m', 'm.id', '=', 'a.medicine_id')
            ->join('cities AS c', 'c.id', '=', 'a.city_id')
            ->where('a.customer_id', $request->user()->id)->where('a.status', '<>', 'cancelled')
            ->orderByDesc('a.updated_at')
            ->get(['a.id', 'a.status', DB::raw(Medicine::LABEL), 'c.name_ar AS city'])]);
    }

    public function storeRequest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'medicine_id' => ['required', Rule::exists('medicines', 'id')->where('is_active', true)],
            'city_id' => ['required', 'exists:cities,id'],
        ]);
        // Asking again re-opens the same row (see the unique key in the migration).
        AvailabilityRequest::updateOrCreate(
            ['customer_id' => $request->user()->id, ...$data],
            ['status' => 'open', 'notified_at' => null]
        );

        return response()->json(['ok' => true], 201);
    }

    public function destroyRequest(Request $request, AvailabilityRequest $availabilityRequest): JsonResponse
    {
        abort_unless($availabilityRequest->customer_id === $request->user()->id, 403);
        $availabilityRequest->update(['status' => 'cancelled']);

        return response()->json(['ok' => true]);
    }

    public function storeMessage(Request $request, Pharmacy $pharmacy): JsonResponse
    {
        abort_unless($pharmacy->review_status === 'approved', 404);
        $data = $request->validate([
            'type' => ['required', Rule::in(['inquiry', 'complaint'])],
            'subject' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        CustomerInteraction::create($data + [
            'pharmacy_id' => $pharmacy->id, 'customer_id' => $request->user()->id, 'channel' => 'app',
        ]);

        return response()->json(['ok' => true], 201);
    }

    public function notifications(Request $request): JsonResponse
    {
        return response()->json([
            'unread' => $request->user()->unreadNotifications()->count(),
            'notifications' => $request->user()->notifications()->limit(30)->get()
                ->map(fn ($n) => $n->data + ['id' => $n->id, 'read' => $n->read_at !== null, 'at' => $n->created_at->toDateTimeString()]),
        ]);
    }

    public function readNotifications(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
