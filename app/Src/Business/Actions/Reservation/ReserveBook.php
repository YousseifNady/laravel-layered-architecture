<?php

namespace App\Src\Business\Actions\Reservation;

use App\Src\Business\Exceptions\Book\BookNotFoundException;
use App\Src\Business\Exceptions\Reservation\AlreadyReservedException;
use App\Src\Business\Exceptions\Reservation\BookHasAvailableCopyException;
use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Book;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use Illuminate\Support\Facades\DB;

class ReserveBook
{
    public function handle(int $bookId): Reservation
    {
        return DB::transaction(function () use ($bookId) {
            $this->assertBookExists($bookId);
            $this->assertBookHasNoAvailableCopy($bookId);

            $user = $this->getUser();
            $this->assertUserDoseNotHaveWaitingOrNotifiedReservation($bookId, $user);

            $reservation = Reservation::create([
                'user_id' => $user->id,
                'book_id' => $bookId,
                'status' => ReservationStatus::Waiting,
            ]);

            return $reservation;
        });
    }

    private function assertBookExists(int $bookId): void
    {
        $isBookExists = Book::where('id', $bookId)->exists();

        if (! $isBookExists) {
            throw new BookNotFoundException;
        }
    }

    private function assertBookHasNoAvailableCopy(int $bookId): void
    {
        $availableCopy = Copy::query()
            ->where('book_id', $bookId)
            ->where('status', CopyStatus::Available)
            ->lockForUpdate()
            ->first();

        if ($availableCopy) {
            throw new BookHasAvailableCopyException;
        }
    }

    private function getUser(): User
    {
        /**
         * Mocked because no auth
         * 'user_id' => auth()->id()
         */
        return User::query()
            ->lockForUpdate()
            ->first();
    }

    private function assertUserDoseNotHaveWaitingOrNotifiedReservation(int $bookId, User $user): void
    {
        $isUserHasWaitingOrNotifiedReservation = $user->reservations()
            ->where('book_id', $bookId)
            ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
            ->exists();

        if ($isUserHasWaitingOrNotifiedReservation) {
            throw new AlreadyReservedException;
        }
    }
}
