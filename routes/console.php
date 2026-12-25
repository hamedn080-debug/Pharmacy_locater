<?php

use Illuminate\Support\Facades\Schedule;

// Locally: php artisan schedule:work
Schedule::command('pharmaconnect:expire-reservations')->everyMinute()->withoutOverlapping();
Schedule::command('pharmaconnect:stock-alerts')->dailyAt('08:00');
