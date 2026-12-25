<?php

namespace App\Console\Commands;

use App\Models\Pharmacy;
use App\Models\User;
use App\Notifications\PharmaNotification;
use App\Services\AlertService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendStockAlerts extends Command
{
    protected $signature = 'pharmaconnect:stock-alerts';

    protected $description = 'One message per pharmacy per day about low stock and expiry dates';

    public function handle(AlertService $alerts): int
    {
        $sent = 0;
        foreach (Pharmacy::where('review_status', 'approved')->get() as $pharmacy) {
            $low = count($alerts->lowStock($pharmacy->id));
            $expiring = count($alerts->expiring($pharmacy->id));

            // add() is false when the key exists, so running the command twice sends one message.
            if ($low + $expiring > 0 && Cache::add('stock-alert:'.$pharmacy->id.':'.now()->toDateString(), 1, now()->endOfDay())) {
                User::find($pharmacy->owner_id)?->notify(new PharmaNotification(
                    'stock', __('notify.stock_title', ['pharmacy' => $pharmacy->name_ar]),
                    __('notify.stock_body', ['low' => $low, 'expiring' => $expiring]), '/owner'
                ));
                $sent++;
            }
        }
        $this->info($sent.' alerts sent.');

        return self::SUCCESS;
    }
}
