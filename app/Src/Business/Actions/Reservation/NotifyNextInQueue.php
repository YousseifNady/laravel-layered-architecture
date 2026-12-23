<?php

namespace App\Src\Business\Actions\Reservation;

use App\Src\Business\Mail\Reservation\ReservedBookAvailable;
use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class NotifyNextInQueue
{
    public function handle(int $bookId): void
    {
        $reservation = DB::transaction(function () use ($bookId): ?Reservation {
            $reservation = Reservation::query()
                ->where('book_id', $bookId)
                ->waiting()
                ->lockForUpdate()
                ->first();

            if (! $reservation) {
                $this->releaseExcessOnHoldCopies($bookId);

                return null;
            }

            $reservation->update([
                'status' => ReservationStatus::Notified,
                'notified_at' => now(),
                'expires_at' => now()->addHours(config('library.reservation_hold_hours')),
            ]);

            return $reservation;
        });

        if ($reservation) {
            $this->notifyReservationUser($reservation);
        }
    }

    private function releaseExcessOnHoldCopies(int $bookId): void
    {
        $notifiedReservationsCount = Reservation::query()
            ->where('book_id', $bookId)
            ->where('status', ReservationStatus::Notified)
            ->count();

        $onHoldCopies = Copy::query()
            ->where('book_id', $bookId)
            ->where('status', CopyStatus::OnHold)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $excessCopiesCount = max(0, $onHoldCopies->count() - $notifiedReservationsCount);

        foreach ($onHoldCopies->take($excessCopiesCount) as $copy) {
            $copy->update([
                'status' => CopyStatus::Available,
            ]);
        }
    }

    private function notifyReservationUser(Reservation $reservation): void
    {
        $reservation->load(['user', 'book']);

        Mail::to($reservation->user->email)->queue(
            new ReservedBookAvailable(
                bookTitle: $reservation->book->title,
                expiresAt: $reservation->expires_at->format('Y-m-d H:i')
            )
        );
    }
}
