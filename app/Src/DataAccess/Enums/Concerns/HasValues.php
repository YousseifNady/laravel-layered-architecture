<?php

namespace App\Src\DataAccess\Enums\Concerns;

trait HasValues
{
    /**
     * Get all backed values defined on the enum.
     *
     * @return array<int, int|string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
