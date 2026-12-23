<?php

namespace App\Src\Business\Actions\Fine;

use App\Src\Business\Actions\Concerns\PaginatesResults;
use App\Src\DataAccess\Models\Fine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class PaginateFines
{
    use PaginatesResults;

    public function handle(
        ?int $userId,
        ?bool $paid = null,
        ?int $perPage = null,
        ?int $page = null
    ): LengthAwarePaginator {
        $query = $this->finesQuery($userId);
        $this->applyPaidFilter($query, $paid);

        return $this->paginateQuery(
            query: $query,
            perPage: $perPage,
            page: $page,
            filters: ['paid' => $this->paidFilterValue($paid)]
        );
    }

    private function finesQuery(?int $userId): Builder
    {
        return Fine::query()
            ->when($userId !== null, fn (Builder $query): Builder => $query->where('user_id', $userId))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    private function applyPaidFilter(Builder $query, ?bool $paid): void
    {
        if ($paid === true) {
            $query->whereNotNull('paid_at');
        } elseif ($paid === false) {
            $query->whereNull('paid_at');
        }
    }

    private function paidFilterValue(?bool $paid): ?string
    {
        return match ($paid) {
            null => null,
            false => 'false',
            true => 'true',
        };
    }
}
