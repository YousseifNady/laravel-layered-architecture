<?php

namespace App\Src\Business\Actions\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

trait PaginatesResults
{
    private const DEFAULT_PAGE = 1;

    private const DEFAULT_PER_PAGE = 15;

    /**
     * @param  array<string, int|string|bool|null>  $filters
     */
    protected function paginateQuery(
        Builder $query,
        ?int $perPage = null,
        ?int $page = null,
        array $filters = []
    ): LengthAwarePaginator {
        $perPage ??= self::DEFAULT_PER_PAGE;
        $page ??= self::DEFAULT_PAGE;
        $filters = array_filter($filters, static fn (mixed $value): bool => $value !== null);

        return $query
            ->paginate($perPage, ['*'], 'page', $page)
            ->appends([...$filters, 'per_page' => $perPage]);
    }
}
