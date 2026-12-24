<?php

namespace App\Src\Business\Exceptions\Reservation;

use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;

class AlreadyReservedException extends InvalidStateTransitionException
{
    public function __construct()
    {
        parent::__construct('Member already has a waiting or notified reservation for this book');
    }
}
