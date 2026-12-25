<?php

// Business rules that may change without touching the code.
return [
    'hold_minutes' => 120,          // how long a reservation lasts
    'max_active_holds' => 3,        // per customer
    'max_units_per_hold' => 5,
    'limited_stock' => 5,           // fewer available units than this = "limited"
    'expiry_alert_days' => [60, 30],
    'trust_hours' => ['fresh' => 24, 'aging' => 72],
    // Below sure_score the result is only a suggestion ("did you mean ...?"), never an answer.
    'search' => ['min_score' => 0.62, 'sure_score' => 0.75, 'max_medicines' => 12],
];
