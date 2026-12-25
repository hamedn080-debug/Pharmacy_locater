<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\PharmaNotification;
use App\Services\Availability;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** The customer's own reservations. */
class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    public function index(Request $request): JsonResponse
    {
        $rows = DB::table('reservations AS r')
            ->join('pharmacy_medicine AS pm', 'pm.id', '=', 'r.pharmacy_medicine_id')
            ->join('medicines AS m', 'm.id', '=', 'pm.medicine_id')
            ->join('pharmacies AS p', 'p.id', '=', 'pm.pharmacy_id')
            ->where('r.customer_id', $request->user()->id)
            ->orderByDesc('r.id')->limit(50)
            ->get(['r.id', 'r.code', 'r.quantity', 'r.unit_price', 'r.status', 'r.expires_at',
                DB::raw(Medicine::LABEL), 'm.dispensing_type', 'm.dosage_form', 'p.name_ar AS pharmacy', 'p.address_ar AS address', 'p.phone', 'p.latitude', 'p.longitude']);

        // Between the end of a hold and the next scheduler run the row still says "active".
        $now = now()->toDateTimeString();
        $rows->each(function ($r) use ($now): void {
            if ($r->status === 'active' && $r->expires_at <= $now) {
                $r->status = 'expired';
            }
        });

        return response()->json(['reservations' => $rows]);
    }

    public function store(Request $request, Availability $availability): JsonResponse
    {
        $data = $request->validate([
            'offer_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);
        $reservation = $this->reservations->create($request->user()->id, (int) $data['offer_id'], (int) $data['quantity']);

        $offer = $availability->find((int) $data['offer_id']);
        User::find($offer->owner_id)?->notify(new PharmaNotification(
            'reservation', __('notify.reserved_title'),
            __('notify.reserved_body', ['medicine' => $offer->label, 'quantity' => $data['quantity'], 'code' => $reservation->code]), '/owner'
        ));

        return response()->json($reservation, 201);
    }

    public function destroy(Request $request, Reservation $reservation): JsonResponse
    {
        Gate::authorize('cancelOwn', $reservation);
        $this->reservations->cancel($reservation->id, $request->user()->id, __('ui.cancelled_by_customer'));

        return response()->json(['ok' => true]);
    }
}
