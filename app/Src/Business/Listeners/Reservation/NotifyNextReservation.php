<?php

namespace App\Src\Business\Listeners\Reservation;

use App\Src\Business\Actions\Reservation\NotifyNextInQueue;
use App\Src\Business\Events\Loan\BookReturned;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class NotifyNextReservation implements ShouldQueue
{
    use InteractsWithQueue;

    public function __construct(private NotifyNextInQueue $notifyNextInQueue) {}

    public function handle(BookReturned $event): void
    {
        $this->notifyNextInQueue->handle($event->bookId);
    }
}
