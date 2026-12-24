<?php

namespace App\Src\Business\Actions\Reservation;

use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Reservation;
use Illuminate\Database\Eloquent\Collection;

class ExpireReservations
{
    public function __construct(
        private NotifyNextInQueue $notifyNextInQueue
    ) {}

    public function handle(): void
    {
        $now = now();

        Reservation::query()
            ->where('status', ReservationStatus::Notified)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->chunkById(10, function (Collection $reservations) use ($now): bool {
                foreach ($reservations as $reservation) {
                    $wasExpired = Reservation::query()
                        ->whereKey($reservation->getKey())
                        ->where('status', ReservationStatus::Notified)
                        ->where('expires_at', '<=', $now)
                        ->update([
                            'status' => ReservationStatus::Expired,
                        ]);

                    if ($wasExpired > 0) {
                        $this->notifyNextInQueue->handle($reservation->book_id);
                    }
                }

                return true;
            });
    }
}
