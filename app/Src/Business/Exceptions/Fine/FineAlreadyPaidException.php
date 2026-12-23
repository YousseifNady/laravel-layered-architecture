<?php

namespace App\Src\Business\Exceptions\Fine;

use App\Src\Business\Exceptions\Base\InvalidStateTransitionException;

class FineAlreadyPaidException extends InvalidStateTransitionException
{
    public function __construct()
    {
        parent::__construct('Fine already paid');
    }
}
