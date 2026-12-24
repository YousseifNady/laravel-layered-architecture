<?php

namespace App\Src\Business\Exceptions\Loan;

use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;

class InvalidBorrowTimeFormatException extends InvalidStateTransitionException
{
    public function __construct()
    {
        parent::__construct('Invalid borrow time format');
    }
}
