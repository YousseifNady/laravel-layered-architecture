<?php

namespace App\Src\Business\Actions\Loan;

use App\Src\Business\Exceptions\Book\BookReservedByOthersException;
use App\Src\Business\Exceptions\Loan\LoanAlreadyReturnedException;
use App\Src\Business\Exceptions\Loan\LoanNotFoundException;
use App\Src\Business\Exceptions\Loan\LoanOverDueException;
use App\Src\Business\Exceptions\Loan\RenewalLimitReachedException;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\Reservation;
use Illuminate\Support\Facades\DB;

class RenewLoan
{
    public function handle(int $loanId): void
    {
        DB::transaction(function () use ($loanId) {
            $loan = $this->findLoanOrFail($loanId);

            $this->validateBeforeRenew($loan);

            $loan->update([
                'due_at' => $loan->due_at->addDays(config('library.loan_days')),
                'renewals_count' => $loan->renewals_count + 1,
            ]);
        });
    }

    private function findLoanOrFail(int $loanId): Loan
    {
        $loan = Loan::query()
            ->with('copy.book')
            ->lockForUpdate()
            ->find($loanId);

        if (! $loan) {
            throw new LoanNotFoundException;
        }

        return $loan;
    }

    private function validateBeforeRenew(Loan $loan): void
    {
        $this->assertLoanNotReturned($loan);
        $this->assertLoanNotOverDue($loan);
        $this->assertLoanNotLimited($loan);
        $this->assertBookNotReservedByOthers($loan);
    }

    private function assertLoanNotReturned(Loan $loan): void
    {
        if (! empty($loan->returned_at)) {
            throw new LoanAlreadyReturnedException;
        }
    }

    private function assertLoanNotOverDue(Loan $loan): void
    {
        if ($loan->due_at->lt(now())) {
            throw new LoanOverDueException;
        }
    }

    private function assertLoanNotLimited(Loan $loan): void
    {
        $maxRenewals = config('library.max_renewals');

        if ($loan->renewals_count >= $maxRenewals) {
            throw new RenewalLimitReachedException;
        }
    }

    private function assertBookNotReservedByOthers(Loan $loan): void
    {
        $isBookReservedByOther = Reservation::where('book_id', $loan->copy->book_id)
            ->whereIn('status', [ReservationStatus::Waiting, ReservationStatus::Notified])
            ->where('user_id', '!=', $loan->user_id)
            ->exists();

        if ($isBookReservedByOther) {
            throw new BookReservedByOthersException;
        }
    }
}
