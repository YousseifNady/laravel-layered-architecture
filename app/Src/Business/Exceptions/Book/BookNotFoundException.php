<?php

namespace App\Src\Business\Exceptions\Book;

use App\Src\Business\Exceptions\Base\ResourceNotFoundException;

class BookNotFoundException extends ResourceNotFoundException
{
    public function __construct()
    {
        parent::__construct('Book not found');
    }
}
