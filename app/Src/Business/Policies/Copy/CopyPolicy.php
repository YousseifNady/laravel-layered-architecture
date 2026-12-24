<?php

namespace App\Src\Business\Policies\Copy;

use App\Src\DataAccess\Enums\User\UserRole;
use App\Src\DataAccess\Models\User;

class CopyPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::Librarian;
    }
}
