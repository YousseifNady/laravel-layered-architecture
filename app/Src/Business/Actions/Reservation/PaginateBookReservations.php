<?php

namespace App\Src\Business\Actions\Reservation;

use App\Src\Business\Actions\Concerns\PaginatesResults;
use App\Src\Business\Exceptions\Book\BookNotFoundException;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class PaginateBookReservations
{
    use PaginatesResults;

    public function handle(int $bookId, ?int $perPage = null, ?int $page = null): LengthAwarePaginator
    {
        $this->assertBookExists($bookId);

        return $this->paginateQuery(
            query: $this->reservationsQuery($bookId),
            perPage: $perPage,
            page: $page
        );
    }

    private function assertBookExists(int $bookId): void
    {
        if (! Book::query()->whereKey($bookId)->exists()) {
            throw new BookNotFoundException;
        }
    }

    private function reservationsQuery(int $bookId): Builder
    {
        return Reservation::query()
            ->where('book_id', $bookId)
            ->whereIn('status', [
                ReservationStatus::Waiting,
                ReservationStatus::Notified,
            ])
            ->orderBy('created_at')
            ->orderBy('id');
    }
}
