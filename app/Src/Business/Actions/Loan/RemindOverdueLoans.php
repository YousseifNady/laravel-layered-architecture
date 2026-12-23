<?php

namespace App\Src\Business\Actions\Loan;

use App\Src\Business\Mail\Loan\OverdueLoanReminder;
use App\Src\DataAccess\Models\Loan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Mail;

class RemindOverdueLoans
{
    public function handle(): void
    {
        Loan::overdue()
            ->with(['copy.book', 'user'])
            ->chunkById(10, function (Collection $loans): bool {
                foreach ($loans as $loan) {
                    $this->queueReminder($loan);
                }

                return true;
            });
    }

    private function queueReminder(Loan $loan): void
    {
        Mail::to($loan->user->email)
            ->queue(
                new OverdueLoanReminder(
                    bookTitle: $loan->copy->book->title,
                    dueAt: $loan->due_at->format('Y-m-d H:i')
                )
            );
    }
}
