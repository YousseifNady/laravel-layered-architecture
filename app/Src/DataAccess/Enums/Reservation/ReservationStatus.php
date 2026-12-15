<?php

namespace App\Src\DataAccess\Enums\Reservation;

use App\Src\DataAccess\Enums\Concerns\HasValues;

enum ReservationStatus: string
{
    use HasValues;

    case Waiting = 'waiting';
    case Notified = 'notified';
    case Fulfilled = 'fulfilled';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}
