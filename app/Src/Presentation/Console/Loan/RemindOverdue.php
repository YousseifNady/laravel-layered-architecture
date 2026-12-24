<?php

namespace App\Src\Presentation\Console\Loan;

use App\Src\Business\Actions\Loan\RemindOverdueLoans;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('library:remind-overdue')]
#[Description('Queue reminders for overdue loans')]
class RemindOverdue extends Command
{
    public function handle(RemindOverdueLoans $action): int
    {
        $action->handle();

        return self::SUCCESS;
    }
}
