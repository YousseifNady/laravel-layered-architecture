<?php

namespace App\Src\Business\Exceptions\Loan;

use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;

class InvalidDueTimeFormatException extends InvalidStateTransitionException
{
    public function __construct()
    {
        parent::__construct('Invalid due time format');
    }
}
