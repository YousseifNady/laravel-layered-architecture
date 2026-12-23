<?php

namespace App\Src\Business\Exceptions\User;

use App\Src\Business\Exceptions\Base\ResourceNotFoundException;

class UserNotFoundException extends ResourceNotFoundException
{
    public function __construct()
    {
        parent::__construct('User not found');
    }
}
