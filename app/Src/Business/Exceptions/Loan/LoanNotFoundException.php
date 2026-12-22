<?php

namespace App\Src\Business\Exceptions\Loan;

use App\Src\Business\Exceptions\Base\ResourceNotFoundException;

class LoanNotFoundException extends ResourceNotFoundException
{
    public function __construct()
    {
        parent::__construct('Loan not found');
    }
}
