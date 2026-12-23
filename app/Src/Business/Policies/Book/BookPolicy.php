<?php

namespace App\Src\Business\Policies\Book;

use App\Src\DataAccess\Enums\User\UserRole;
use App\Src\DataAccess\Models\User;

class BookPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::Librarian;
    }
}
