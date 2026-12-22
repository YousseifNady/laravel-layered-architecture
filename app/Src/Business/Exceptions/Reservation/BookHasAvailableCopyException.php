<?php

namespace App\Src\Business\Exceptions\Reservation;

use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;

class BookHasAvailableCopyException extends InvalidStateTransitionException
{
    public function __construct()
    {
        parent::__construct('Book has an available copy');
    }
}
