<?php

namespace App\Src\Business\Actions\Book;

use App\Src\Business\Exceptions\Book\BookException;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;

class AddCopyAction
{
    public function handle(
        int $bookId,
        string $barcode
    ): void {
        $this->validateBeforeStore($bookId);

        Copy::create([
            'book_id' => $bookId,
            'barcode' => $barcode
        ]);
    }

    private function validateBeforeStore(int $bookId): void
    {
        $this->assertBookExists($bookId);
    }

    private function assertBookExists(int $bookId): void
    {
        $book = Book::find($bookId);

        if (empty($book)) {
            throw BookException::BookNotFound();
        }
    }
}
