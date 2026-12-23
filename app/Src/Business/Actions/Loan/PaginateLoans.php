<?php

namespace App\Src\Business\Actions\Loan;

use App\Src\Business\Actions\Concerns\PaginatesResults;
use App\Src\DataAccess\Enums\Loan\LoanStatus;
use App\Src\DataAccess\Models\Loan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class PaginateLoans
{
    use PaginatesResults;

    public function handle(
        ?int $userId,
        ?string $status = null,
        ?int $perPage = null,
        ?int $page = null
    ): LengthAwarePaginator {
        $loanStatus = $this->resolveLoanStatus($status);
        $query = $this->loansQuery($userId);
        $this->applyStatusFilter($query, $loanStatus);

        return $this->paginateQuery(
            query: $query,
            perPage: $perPage,
            page: $page,
            filters: ['status' => $loanStatus?->value]
        );
    }

    private function resolveLoanStatus(?string $status): ?LoanStatus
    {
        return $status === null ? null : LoanStatus::from($status);
    }

    private function loansQuery(?int $userId): Builder
    {
        return Loan::query()
            ->when($userId !== null, fn (Builder $query): Builder => $query->where('user_id', $userId))
            ->with(['copy.book', 'fines'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    private function applyStatusFilter(Builder $query, ?LoanStatus $status): void
    {
        if ($status === LoanStatus::Active) {
            $query->active();
        } elseif ($status === LoanStatus::Returned) {
            $query->whereNotNull('returned_at');
        }
    }
}
