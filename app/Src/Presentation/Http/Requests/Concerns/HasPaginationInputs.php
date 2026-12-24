<?php

namespace App\Src\Presentation\Http\Requests\Concerns;

trait HasPaginationInputs
{
    private const MAX_PER_PAGE = 100;

    protected function paginationRules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }
}
