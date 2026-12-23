<?php

namespace App\Src\Business\Policies\Loan;

use App\Src\DataAccess\Enums\User\UserRole;
use App\Src\DataAccess\Models\Loan;
use App\Src\DataAccess\Models\User;
use Illuminate\Auth\Access\Response;

class LoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Member
            || $user->role === UserRole::Librarian;
    }

    public function viewAll(User $user): bool
    {
        return $user->role === UserRole::Librarian;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Librarian;
    }

    public function returnCopy(User $user): bool
    {
        return $user->role === UserRole::Librarian;
    }

    public function renew(User $user, int $loanId): Response
    {
        $loan = Loan::query()->find($loanId);

        if (! $loan) {
            return Response::denyAsNotFound();
        }

        if ($user->role === UserRole::Librarian) {
            return Response::allow();
        }

        if ($user->role === UserRole::Member && $loan->user_id === $user->getKey()) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }
}
