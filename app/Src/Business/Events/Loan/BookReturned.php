<?php

namespace App\Src\Business\Events\Loan;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class BookReturned implements ShouldDispatchAfterCommit
{
    public int $bookId;

    public function __construct(int $bookId)
    {
        $this->bookId = $bookId;
    }
}
