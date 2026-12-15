<?php

namespace App\Src\DataAccess\Enums\Copy;

use App\Src\DataAccess\Enums\Concerns\HasValues;

enum CopyStatus: string
{
    use HasValues;

    case Available = 'available';
    case Loaned = 'loaned';
    case OnHold = 'on_hold';
}
