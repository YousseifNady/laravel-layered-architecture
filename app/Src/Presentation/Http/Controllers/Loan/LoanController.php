<?php

namespace App\Src\Presentation\Http\Controllers\Loan;

use App\Src\Business\Actions\Loan\AddLoan;
use App\Src\Business\Actions\Loan\PaginateLoans;
use App\Src\Business\Actions\Loan\RenewLoan;
use App\Src\Business\Actions\Loan\ReturnCopy;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Loan\IndexLoansRequest;
use App\Src\Presentation\Http\Requests\Loan\StoreLoanRequest;
use App\Src\Presentation\Http\Resources\Loan\LoanResource;
use App\Src\Presentation\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class LoanController extends Controller
{
    public function index(IndexLoansRequest $request, PaginateLoans $action): JsonResponse
    {
        Gate::authorize('loans.viewAny');

        $filters = $request->validated();
        $userId = Gate::allows('loans.viewAll') ? null : Auth::id();

        $loans = $action->handle(
            userId: $userId,
            status: Arr::get($filters, 'status'),
            perPage: Arr::get($filters, 'per_page'),
            page: Arr::get($filters, 'page')
        );

        return ApiResponse::paginated(
            data: LoanResource::collection($loans),
            message: 'Loans retrieved successfully'
        );
    }

    public function store(StoreLoanRequest $request, AddLoan $action): JsonResponse
    {
        Gate::authorize('loans.create');

        $data = $request->validated();

        $action->handle(
            userId: Auth::id(),
            copyId: Arr::get($data, 'copy_id'),
            borrowedAt: Arr::get($data, 'borrowed_at'),
            dueAt: Arr::get($data, 'due_at')
        );

        return ApiResponse::success(
            message: 'Loan created successfully',
            status: 201
        );
    }

    public function returnCopy(ReturnCopy $action, int $loanId): JsonResponse
    {
        Gate::authorize('loans.return');

        $returnedLoan = $action->handle(loanId: $loanId);

        $responseData = new LoanResource($returnedLoan);

        return ApiResponse::success(
            data: $responseData,
            message: 'Loan returned successfully'
        );
    }

    public function renew(RenewLoan $action, int $loanId): JsonResponse
    {
        Gate::authorize('loans.renew', [$loanId]);

        $action->handle(loanId: $loanId);

        return ApiResponse::success(message: 'Loan renewed successfully');
    }
}
