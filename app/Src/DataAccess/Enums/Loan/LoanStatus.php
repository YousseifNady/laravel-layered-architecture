<?php

namespace App\Src\DataAccess\Enums\Loan;

enum LoanStatus: string
{
    case Active = 'active';
    case Returned = 'returned';
}
