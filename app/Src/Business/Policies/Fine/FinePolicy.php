<?php

namespace App\Src\Business\Policies\Fine;

use App\Src\DataAccess\Enums\User\UserRole;
use App\Src\DataAccess\Models\User;

class FinePolicy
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

    public function pay(User $user): bool
    {
        return $user->role === UserRole::Librarian;
    }
}
