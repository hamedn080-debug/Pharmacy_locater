<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\PharmaNotification;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    public function __construct(private readonly ReservationService $reservations) {}

    public function index(Pharmacy $pharmacy): JsonResponse
    {
        Gate::authorize('manage', $pharmacy);

        return response()->json(['reservations' => DB::table('reservations AS r')
            ->join('pharmacy_medicine AS pm', 'pm.id', '=', 'r.pharmacy_medicine_id')
            ->join('medicines AS m', 'm.id', '=', 'pm.medicine_id')
            ->join('users AS u', 'u.id', '=', 'r.customer_id')
            ->where('pm.pharmacy_id', $pharmacy->id)->where('r.status', 'active')->where('r.expires_at', '>', now())
            ->orderBy('r.expires_at')
            ->get(['r.id', 'r.code', 'r.quantity', 'r.unit_price', 'r.expires_at', DB::raw(Medicine::LABEL), 'm.dispensing_type', 'u.name AS customer', 'u.phone'])]);
    }

    /** The code is what the customer shows, so a wrong row cannot be handed out by mistake. */
    public function pickUp(Request $request, Reservation $reservation): JsonResponse
    {
        Gate::authorize('fulfil', $reservation);
        $code = strtoupper(trim($request->validate(['code' => ['required', 'string', 'size:8']])['code']));
        abort_unless(hash_equals($reservation->code, $code), 422, __('rules.wrong_code'));
        $this->reservations->pickUp($reservation->id, $request->user()->id);

        return response()->json(['ok' => true]);
    }

    public function cancel(Request $request, Reservation $reservation): JsonResponse
    {
        Gate::authorize('fulfil', $reservation);
        $reason = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']])['reason'];
        $this->reservations->cancel($reservation->id, $request->user()->id, $reason);
        User::find($reservation->customer_id)?->notify(new PharmaNotification(
            'cancelled', __('notify.cancelled_title', ['code' => $reservation->code]), $reason
        ));

        return response()->json(['ok' => true]);
    }
}
