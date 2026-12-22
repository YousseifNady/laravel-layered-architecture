<?php

namespace App\Src\Business\Events\Loan;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class CopyReturned implements ShouldDispatchAfterCommit
{
    public int $loanId;

    public int $copyId;

    public function __construct(int $loanId, int $copyId)
    {
        $this->loanId = $loanId;
        $this->copyId = $copyId;
    }
}
