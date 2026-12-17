<?php

namespace App\Src\Business\Exceptions\Book;

use InvalidArgumentException;

class BookException extends InvalidArgumentException
{
    public static function BookNotFound(): self
    {
        return new self('Book not found');
    }

    public static function BookAlreadyExists(): self
    {
        return new self('Book already exists');
    }
}
