<?php

namespace App\Src\Business\Exceptions\Book;

use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;

class BookReservedByOthersException extends InvalidStateTransitionException
{
    public function __construct()
    {
        parent::__construct('Book reserved by others');
    }
}
