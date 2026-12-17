<?php

namespace App\Src\Business\Exceptions\Loan;

use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;

class BorrowTimeNotBeforeDueTImeException extends InvalidStateTransitionException
{
    public function __construct()
    {
        parent::__construct('Borrow time must be before due time');
    }
}
