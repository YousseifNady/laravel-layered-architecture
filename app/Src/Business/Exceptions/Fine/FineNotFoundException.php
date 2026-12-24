<?php

namespace App\Src\Business\Exceptions\Fine;

use App\Src\Business\Exceptions\Base\ResourceNotFoundException;

class FineNotFoundException extends ResourceNotFoundException
{
    public function __construct()
    {
        parent::__construct('Fine not found');
    }
}
