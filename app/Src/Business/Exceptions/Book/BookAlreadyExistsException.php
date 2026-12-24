<?php

namespace App\Src\Business\Exceptions\Book;

use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;

class BookAlreadyExistsException extends InvalidStateTransitionException
{
    public function __construct()
    {
        parent::__construct('Book already exists');
    }
}
