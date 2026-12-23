<?php

namespace App\Src\Business\Jobs\Reservation;

use App\Src\Business\Actions\Reservation\ExpireReservations as ExpireReservationsAction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExpireReservations implements ShouldQueue
{
    use Queueable;

    public function handle(ExpireReservationsAction $action): void
    {
        $action->handle();
    }
}
