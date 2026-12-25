<?php

namespace App\Policies;

use App\Models\Pharmacy;
use App\Models\User;

/** The role says what you may do. The policy says to whose pharmacy. */
class PharmacyPolicy
{
    public function manage(User $user, Pharmacy $pharmacy): bool
    {
        return $pharmacy->owner_id === $user->id;
    }
}
