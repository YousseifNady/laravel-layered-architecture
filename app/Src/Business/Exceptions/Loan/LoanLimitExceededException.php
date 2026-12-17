<?php

namespace App\Src\Business\Exceptions\Loan;

use App\Src\Business\Exceptions\Base\BusinessRuleViolationException;

class LoanLimitExceededException extends BusinessRuleViolationException
{
    public function __construct()
    {
        parent::__construct('Loan limit exceeded');
    }
}
