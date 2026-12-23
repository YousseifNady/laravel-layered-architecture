<?php

namespace App\Src\Presentation\Http\Controllers\Loan;

use App\Src\Business\Actions\Loan\AddLoan;
use App\Src\Business\Actions\Loan\RenewLoan;
use App\Src\Business\Actions\Loan\ReturnCopy;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Loan\StoreLoanRequest;
use App\Src\Presentation\Http\Resources\Loan\LoanResource;
use App\Src\Presentation\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class LoanController extends Controller
{
    public function store(StoreLoanRequest $request, AddLoan $action)
    {
        $data = $request->validated();

        $action->handle(
            copyId: $data['copy_id'],
            borrowedAt: $data['borrowed_at'],
            dueAt: $data['due_at']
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
