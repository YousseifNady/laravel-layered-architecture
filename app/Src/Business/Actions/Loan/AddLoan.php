<?php

namespace App\Src\Business\Actions\Loan;

use App\Src\Business\Exceptions\Copy\CopyNotAvailableException;
use App\Src\Business\Exceptions\Copy\CopyNotFoundException;
use App\Src\Business\Exceptions\Fine\UnpaidFineExceededException;
use App\Src\Business\Exceptions\Loan\BorrowPeriodExceededException;
use App\Src\Business\Exceptions\Loan\BorrowTimeNotBeforeDueTImeException;
use App\Src\Business\Exceptions\Loan\InvalidBorrowTimeFormatException;
use App\Src\Business\Exceptions\Loan\InvalidDueTimeFormatException;
use App\Src\Business\Exceptions\Loan\LoanLimitExceededException;
use App\Src\Business\Exceptions\User\UserNotFoundException;
use App\Src\DataAccess\Enums\Copy\CopyStatus;
use App\Src\DataAccess\Enums\Reservation\ReservationStatus;
use App\Src\DataAccess\Models\Copy;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\Reservation;
use App\Src\DataAccess\Models\User;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\DB;

class AddLoan
{
    public function handle(
        int $userId,
        int $copyId,
        string $borrowedAt,
        string $dueAt
    ): void {
        [$borrowedAt, $dueAt] = $this->validateBeforeBorrow(
            $borrowedAt,
            $dueAt
        );

        DB::transaction(function () use ($userId, $copyId, $borrowedAt, $dueAt) {
            $copy = $this->findCopy($copyId);
            $user = $this->findUser($userId);
            $reservation = $this->findReservationForOnHoldCopy($copy, $user);

            $this->assertLoanLimitNotExceeded($user);
            $this->assertFinesLimitNotExceeded($user);

            $reservation?->update([
                'status' => ReservationStatus::Fulfilled,
            ]);

            Loan::create([
                'user_id' => $user->id,
                'copy_id' => $copyId,
                'borrowed_at' => $borrowedAt,
                'due_at' => $dueAt,
            ]);

            $this->setCopyAsLoaned($copy);
        });
    }

    private function findUser(int $userId): User
    {
        $user = User::query()
            ->lockForUpdate()
            ->find($userId);

        if (! $user) {
            throw new UserNotFoundException;
        }

        return $user;
    }

    private function findCopy(int $copyId): Copy
    {
        $copy = Copy::query()
            ->lockForUpdate()
            ->find($copyId);

        if (! $copy) {
            throw new CopyNotFoundException;
        }

        return $copy;
    }

    private function findReservationForOnHoldCopy(Copy $copy, User $user): ?Reservation
    {
        if ($copy->status === CopyStatus::Available) {
            return null;
        }

        if ($copy->status !== CopyStatus::OnHold) {
            throw new CopyNotAvailableException;
        }

        $reservation = Reservation::query()
            ->where('book_id', $copy->book_id)
            ->where('user_id', $user->id)
            ->where('status', ReservationStatus::Notified)
            ->where('expires_at', '>', now())
            ->lockForUpdate()
            ->first();

        if (! $reservation) {
            throw new CopyNotAvailableException;
        }

        return $reservation;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function validateBeforeBorrow(string $borrowedAt, string $dueAt): array
    {
        $borrowedTime = $this->getBorrowedTime($borrowedAt);
        $dueTime = $this->getDueTime($dueAt);

        $this->assertBorrowPeriodIsValid($borrowedTime, $dueTime);
        $this->assertBorrowPeriodNotExceeded($borrowedTime, $dueTime);

        return [$borrowedTime, $dueTime];
    }

    private function parseDate(string $date): ?Carbon
    {
        try {
            $parsedDate = Carbon::createFromFormat('!Y-m-d', $date);
        } catch (InvalidFormatException) {
            return null;
        }

        if (! $parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            return null;
        }

        return $parsedDate;
    }

    private function getBorrowedTime(string $borrowedAt): Carbon
    {
        $borrowedTime = $this->parseDate($borrowedAt);

        if (! $borrowedTime) {
            throw new InvalidBorrowTimeFormatException;
        }

        return $borrowedTime;
    }

    private function getDueTime(string $dueAt): Carbon
    {
        $dueTime = $this->parseDate($dueAt);

        if (! $dueTime) {
            throw new InvalidDueTimeFormatException;
        }

        return $dueTime;
    }

    private function assertBorrowPeriodIsValid(Carbon $borrowedAt, Carbon $dueAt): void
    {
        if ($borrowedAt->greaterThanOrEqualTo($dueAt)) {
            throw new BorrowTimeNotBeforeDueTImeException;
        }
    }

    private function assertBorrowPeriodNotExceeded(Carbon $borrowedAt, Carbon $dueAt): void
    {
        $allowedBorrowDays = config('library.max_borrow_days');

        $borrowDays = $borrowedAt->diffInDays($dueAt);

        if ($borrowDays > $allowedBorrowDays) {
            throw new BorrowPeriodExceededException;
        }
    }

    private function assertLoanLimitNotExceeded(User $user): void
    {
        $activeLoansCount = $user->loans()
            ->active()
            ->count();

        $allowedLoansCount = config('library.max_loans_count');

        if ($activeLoansCount >= $allowedLoansCount) {
            throw new LoanLimitExceededException;
        }
    }

    private function assertFinesLimitNotExceeded(User $user): void
    {
        $unpaidFinesAmount = $user->fines()
            ->unpaid()
            ->sum('amount');

        $allowedUnpaidFinesAmount = config('library.max_unpaid_fines');

        if ($unpaidFinesAmount > $allowedUnpaidFinesAmount) {
            throw new UnpaidFineExceededException;
        }
    }

    private function setCopyAsLoaned(Copy $copy): void
    {
        $copy->update(['status' => CopyStatus::Loaned]);
    }
}
