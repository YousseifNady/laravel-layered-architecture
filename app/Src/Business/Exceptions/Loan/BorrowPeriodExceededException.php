<?php

namespace App\Src\Business\Exceptions\Loan;

use App\Src\Business\Exceptions\Base\BusinessRuleViolationException;

class BorrowPeriodExceededException extends BusinessRuleViolationException
{
    public function __construct()
    {
        parent::__construct('Borrow period must not exceed the allowed days');
    }
}
