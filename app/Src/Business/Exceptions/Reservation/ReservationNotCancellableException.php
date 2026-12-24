<?php

namespace App\Src\Business\Exceptions\Reservation;

use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;

class ReservationNotCancellableException extends InvalidStateTransitionException
{
    public function __construct()
    {
        parent::__construct('Reservation cannot be cancelled');
    }
}
