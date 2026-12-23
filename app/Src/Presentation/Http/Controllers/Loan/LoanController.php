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

class LoanController extends Controller
{
    public function index(IndexLoansRequest $request, PaginateLoans $action): JsonResponse
    {
        $filters = $request->validated();

        $loans = $action->handle(
            status: Arr::get($filters, 'status'),
            perPage: Arr::get($filters, 'per_page'),
            page: Arr::get($filters, 'page')
        );

        return ApiResponse::paginated(
            data: LoanResource::collection($loans),
            message: 'Loans retrieved successfully'
        );
    }

    public function store(StoreLoanRequest $request, AddLoan $action)
    {
        $data = $request->validated();

        $action->handle(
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
        $returnedLoan = $action->handle(loanId: $loanId);

        $responseData = new LoanResource($returnedLoan);

        return ApiResponse::success(
            data: $responseData,
            message: 'Loan returned successfully'
        );
    }

    public function renew(RenewLoan $action, int $loanId): JsonResponse
    {
        $action->handle(loanId: $loanId);

        return ApiResponse::success(message: 'Loan renewed successfully');
    }
}
