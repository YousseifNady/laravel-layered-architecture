<?php

return [
    'max_loans_count' => env('MAX_LOANS_COUNT', 3),

    'max_borrow_days' => env('MAX_BORROW_DAYS', 14),

    'max_unpaid_fines' => env('MAX_UNPAID_FINES', 100),

    'reservation_hold_hours' => env('RESERVATION_HOLD_HOURS', 48),

    'max_renewals' => env('MAX_RENEWALS', env('MAX_RENEW_COUNT', 2)),

    'loan_days' => env('LOAN_DAYS', env('MAX_BORROW_DAYS', 14)),
];
