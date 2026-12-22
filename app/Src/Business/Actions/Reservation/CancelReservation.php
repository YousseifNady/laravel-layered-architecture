<?php

namespace App\Src\Business\Actions\Reservation;

use App\Src\Business\Exceptions\Reservation\ReservationNotCancellableException;
use App\Src\Business\Exceptions\Reservation\ReservationNotFoundException;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Reservation;
use Illuminate\Support\Facades\DB;

class CancelReservation
{
    public function __construct(private NotifyNextInQueue $notifyNextInQueue) {}

    public function handle(int $reservationId): void
    {
        $bookId = DB::transaction(function () use ($reservationId): ?int {
            $reservation = $this->findReservationOrFail($reservationId);

            $this->validateBeforeCancel($reservation);

            $wasNotified = $reservation->status === ReservationStatus::Notified;

            $reservation->update([
                'status' => ReservationStatus::Cancelled,
            ]);

            return $wasNotified ? $reservation->book_id : null;
        });

        if ($bookId !== null) {
            $this->notifyNextInQueue->handle($bookId);
        }
    }

    private function findReservationOrFail(int $reservationId): Reservation
    {
        $reservation = Reservation::query()
            ->lockForUpdate()
            ->find($reservationId);

        if (! $reservation) {
            throw new ReservationNotFoundException;
        }

        return $reservation;
    }

    private function validateBeforeCancel(Reservation $reservation): void
    {
        $this->assertReservationIsCancellable($reservation);
    }

    private function assertReservationIsCancellable(Reservation $reservation): void
    {
        if (! in_array($reservation->status, [ReservationStatus::Waiting, ReservationStatus::Notified])) {
            throw new ReservationNotCancellableException;
        }
    }
}
