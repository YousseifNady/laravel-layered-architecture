<?php

namespace Tests\Feature\Loan;

use App\Src\Business\Actions\Loan\RemindOverdueLoans;
use App\Src\Business\Jobs\Loan\SendOverdueReminders;
use Tests\TestCase;

class SendOverdueRemindersTest extends TestCase
{
    public function test_job_delegates_reminder_processing_to_the_action(): void
    {
        $action = $this->mock(RemindOverdueLoans::class);
        $action->shouldReceive('handle')->once();

        (new SendOverdueReminders)->handle($action);
    }
}
