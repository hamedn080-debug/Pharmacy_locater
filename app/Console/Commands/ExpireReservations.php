<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\PharmaNotification;
use App\Services\ReservationService;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature = 'pharmaconnect:expire-reservations';

    protected $description = 'Close holds whose time is over and tell the customers';

    public function handle(ReservationService $reservations): int
    {
        $expired = $reservations->expireDue();
        foreach ($expired as $r) {
            User::find($r->customer_id)?->notify(new PharmaNotification(
                'expired', __('notify.expired_title', ['code' => $r->code]), __('notify.expired_body')
            ));
        }
        $this->info(count($expired).' reservations expired.');

        return self::SUCCESS;
    }
}
