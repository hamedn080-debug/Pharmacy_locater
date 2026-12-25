<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function cancelOwn(User $user, Reservation $reservation): bool
    {
        return $reservation->customer_id === $user->id;
    }

    public function fulfil(User $user, Reservation $reservation): bool
    {
        return $reservation->item->pharmacy->owner_id === $user->id;
    }
}
