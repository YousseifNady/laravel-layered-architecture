<?php

return [
    'max_loans_count' => env('MAX_LOANS_COUNT', 3),

    'max_borrow_days' => env('MAX_BORROW_DAYS', 14),

    'max_unpaid_fines' => env('MAX_UNPAID_FINES', 100),

    'reservation_hold_hours' => env('RESERVATION_HOLD_HOURS', 48),
];
