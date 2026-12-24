<?php

namespace App\Src\Business\Exceptions\Fine;

use App\Src\Business\Exceptions\Base\BusinessRuleViolationException;

class UnpaidFineExceededException extends BusinessRuleViolationException
{
    public function __construct()
    {
        parent::__construct('Unpaid fine limit exceeded');
    }
}
