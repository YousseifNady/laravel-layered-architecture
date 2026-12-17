<?php

namespace App\Src\Business\Exceptions\Copy;

use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;

class CopyAlreadyExistsException extends InvalidStateTransitionException
{
    public function __construct()
    {
        parent::__construct('Copy already exists');
    }
}
