<?php

namespace Tests\Feature\Reservation;

use App\Src\Business\Actions\Reservation\ExpireReservations as ExpireReservationsAction;
use App\Src\Business\Jobs\Reservation\ExpireReservations;
use Tests\TestCase;

class ExpireReservationsJobTest extends TestCase
{
    public function test_job_delegates_expiration_processing_to_the_action(): void
    {
        $action = $this->mock(ExpireReservationsAction::class);
        $action->shouldReceive('handle')->once();

        (new ExpireReservations)->handle($action);
    }
}
