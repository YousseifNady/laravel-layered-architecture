<?php

namespace App\Src\Business\Actions\Loan;

use App\Src\Business\Events\Loan\BookReturned;
use App\Src\Business\Exceptions\Loan\LoanAlreadyReturnedException;
use App\Src\Business\Exceptions\Loan\LoanNotFoundException;
use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\Reservation;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReturnCopy
{
    public function handle(int $loanId): Loan
    {
        $loan = DB::transaction(function () use ($loanId) {
            $loan = $this->findLoanOrFail($loanId);

            $this->ensureLoanIsNotReturned($loan);

            $returnedAt = now();
            $this->markLoanAsReturned($loan, $returnedAt);
            $this->createFineIfApplicable($loan, $returnedAt);

            $this->updateCopyAvailabilityBasedOnReservations($loan);

            return $loan;
        });

        $this->dispatchBookReturned($loan);
        $loan->load('fines');

        return $loan;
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

    private function ensureLoanIsNotReturned(Loan $loan): void
    {
        if ($loan->returned_at) {
            throw new LoanAlreadyReturnedException;
        }
    }

    private function markLoanAsReturned(Loan $loan, CarbonInterface $returnedAt): void
    {
        $loan->update([
            'returned_at' => $returnedAt,
        ]);
    }

    private function createFineIfApplicable(Loan $loan, CarbonInterface $returnedAt): void
    {
        $fineAmount = $this->calculateFineAmount($loan, $returnedAt);

        if ($fineAmount === 0) {
            return;
        }

        $loan->fines()->create([
            'user_id' => $loan->user_id,
            'amount' => $fineAmount,
        ]);
    }

    private function calculateFineAmount(Loan $loan, CarbonInterface $returnedAt): int
    {
        $secondsLate = $returnedAt->getTimestamp() - $loan->due_at->getTimestamp();
        if ($secondsLate <= 0) {
            return 0;
        }

        $daysLate = intdiv($secondsLate + 86_399, 86_400);
        $book = $loan->copy->book;

        return min($daysLate * $book->daily_fine_rate, $book->price);
    }

    private function updateCopyAvailabilityBasedOnReservations(Loan $loan): void
    {
        $bookId = $loan->copy->book_id;
        $reservationDemand = $this->countUnexpiredReservationsForBook($bookId);
        $onHoldCopySupply = $this->countOnHoldCopiesForBook($bookId);

        $loan->copy->update([
            'status' => $reservationDemand > $onHoldCopySupply
                ? CopyStatus::OnHold
                : CopyStatus::Available,
        ]);
    }

    private function countUnexpiredReservationsForBook(int $bookId): int
    {
        return Reservation::query()
            ->where('book_id', $bookId)
            ->whereIn('status', [
                ReservationStatus::Waiting->value,
                ReservationStatus::Notified->value,
            ])
            ->where(function (Builder $query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->count();
    }

    private function countOnHoldCopiesForBook(int $bookId): int
    {
        return Copy::query()
            ->where('book_id', $bookId)
            ->where('status', CopyStatus::OnHold->value)
            ->count();
    }

    private function dispatchBookReturned(Loan $loan): void
    {
        event(
            new BookReturned(
                bookId: $loan->copy->book_id
            )
        );
    }
}
