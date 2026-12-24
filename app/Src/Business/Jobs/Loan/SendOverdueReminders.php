<?php

namespace App\Src\Business\Jobs\Loan;

use App\Src\Business\Actions\Loan\RemindOverdueLoans;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendOverdueReminders implements ShouldQueue
{
    use Queueable;

    public function handle(RemindOverdueLoans $action): void
    {
        $action->handle();
    }
}
