<?php

namespace App\Src\Business\Actions\Book;

use App\Src\Business\Exceptions\Book\BookException;
use App\Src\DataAccess\Models\Book;

class AddBookAction
{
    public function handle(
        string $title,
        string $author,
        string $isbn,
        int $dailyFineRate,
        int $price
    ): void {
        $this->validateBeforeStore($isbn);

        Book::create([
            'title' => $title,
            'author' => $author,
            'isbn' => $isbn,
            'daily_fine_rate' => $dailyFineRate,
            'price' => $price,
        ]);
    }

    private function validateBeforeStore(string $isbn): void
    {
        $this->assertBookDoesNotExist($isbn);
    }

    private function assertBookDoesNotExist(string $isbn): void
    {
        $book = Book::where('isbn', $isbn)->first();

        if (!empty($book)) {
            throw BookException::BookAlreadyExists();
        }
    }
}
