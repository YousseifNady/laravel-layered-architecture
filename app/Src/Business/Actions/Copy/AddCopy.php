<?php

namespace App\Src\Business\Actions\Copy;

use App\Src\Business\Exceptions\Book\BookNotFoundException;
use App\Src\Business\Exceptions\Copy\CopyAlreadyExistsException;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;

class AddCopy
{
    public function handle(int $bookId, string $barcode): void
    {
        $this->validateBeforeStore($bookId, $barcode);

        Copy::create([
            'book_id' => $bookId,
            'barcode' => $barcode
        ]);
    }

    private function validateBeforeStore(int $bookId, string $barcode): void
    {
        $this->assertBookExists($bookId);
        $this->assertBarcodeIsUnique($barcode);
    }

    private function assertBookExists(int $bookId): void
    {
        $isBookExists = Book::where('id', $bookId)->exists();

        if (! $isBookExists) {
            throw new BookNotFoundException();
        }
    }

    private function assertBarcodeIsUnique(string $barcode): void
    {
        $isCopyExists = Copy::where('barcode', $barcode)->exists();

        if ($isCopyExists) {
            throw new CopyAlreadyExistsException();
        }
    }
}
