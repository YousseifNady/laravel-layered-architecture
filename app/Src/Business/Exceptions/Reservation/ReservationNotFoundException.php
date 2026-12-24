<?php

namespace App\Src\Business\Exceptions\Reservation;

use App\Src\Business\Exceptions\Base\ResourceNotFoundException;

class ReservationNotFoundException extends ResourceNotFoundException
{
    public function __construct()
    {
        parent::__construct('Reservation not found');
    }
}
