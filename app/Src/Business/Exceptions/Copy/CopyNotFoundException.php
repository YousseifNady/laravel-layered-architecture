<?php

namespace App\Src\Business\Exceptions\Copy;

use App\Src\Business\Exceptions\Base\ResourceNotFoundException;

class CopyNotFoundException extends ResourceNotFoundException
{
    public function __construct()
    {
        parent::__construct('Copy not found');
    }
}
