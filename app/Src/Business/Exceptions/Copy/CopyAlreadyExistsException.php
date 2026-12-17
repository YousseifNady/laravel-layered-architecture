<?php

namespace App\Src\Business\Exceptions\Copy;

use App\Src\Business\Exceptions\Base\BusinessException;

class CopyAlreadyExistsException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Copy already exists');
    }
}
