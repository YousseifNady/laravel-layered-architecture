<?php

namespace App\Src\Presentation\Http\Controllers\Loan;

use App\Src\Business\Actions\Loan\AddLoan;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Loan\StoreLoanRequest;
use App\Src\Presentation\Http\Responses\ApiResponse;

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
}
