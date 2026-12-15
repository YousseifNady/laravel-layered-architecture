<?php

namespace App\Src\DataAccess\Enums\User;

use App\Src\DataAccess\Enums\Concerns\HasValues;

enum UserRole: string
{
    use HasValues;

    case Member = 'member';
    case Librarian = 'librarian';
}
