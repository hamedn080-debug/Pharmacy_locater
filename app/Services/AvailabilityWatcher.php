<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\PharmaNotification;
use Illuminate\Support\Facades\DB;

/** "Tell me when it is available." Called after new stock has been committed. */
class AvailabilityWatcher
{
    public function __construct(private readonly Availability $availability) {}

    public function stockArrived(int $offerId): int
    {
        $offer = $this->availability->find($offerId);
        if ($offer === null || $offer->hidden_because !== null || $offer->dispensing_type === 'controlled') {
            return 0;
        }

        $waiting = DB::select(
            "SELECT id, customer_id FROM availability_requests WHERE medicine_id = ? AND city_id = ? AND status = 'open'",
            [$offer->medicine_id, $offer->city_id]
        );
        $pharmacy = DB::selectOne('SELECT name_ar FROM pharmacies WHERE id = ?', [$offer->pharmacy_id])->name_ar;
        $sent = 0;

        foreach ($waiting as $request) {
            // The status changes first, so two deliveries at once cannot notify twice.
            $claimed = DB::update(
                "UPDATE availability_requests SET status = 'notified', notified_at = ?, updated_at = ? WHERE id = ? AND status = 'open'",
                [now()->toDateTimeString(), now()->toDateTimeString(), $request->id]
            );
            if ($claimed === 1) {
                User::find($request->customer_id)?->notify(new PharmaNotification(
                    'available', __('notify.available_title', ['medicine' => $offer->label]),
                    __('notify.available_body', ['pharmacy' => $pharmacy]), '/?q='.rawurlencode($offer->name_en)
                ));
                $sent++;
            }
        }

        return $sent;
    }
}
