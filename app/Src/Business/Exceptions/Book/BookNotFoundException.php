<?php

namespace App\Src\Business\Exceptions\Book;

use App\Src\Business\Exceptions\Base\BusinessException;

class BookNotFoundException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Book not found');
    }
}
