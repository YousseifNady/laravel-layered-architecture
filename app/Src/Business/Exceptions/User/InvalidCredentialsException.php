<?php

namespace App\Src\Business\Exceptions\User;

use App\Src\Business\Exceptions\Base\AuthenticationFailedException;

class InvalidCredentialsException extends AuthenticationFailedException
{
    public function __construct()
    {
        parent::__construct('Email or password is incorrect.');
    }
}
