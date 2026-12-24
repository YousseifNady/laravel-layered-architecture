<?php

namespace App\Src\Business\Exceptions\Loan;

use App\Src\Business\Exceptions\Base\BusinessRuleViolationException;

class LoanOverDueException extends BusinessRuleViolationException
{
    public function __construct()
    {
        parent::__construct('Loan over due');
    }
}
